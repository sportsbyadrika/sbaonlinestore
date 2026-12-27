<?php

declare(strict_types=1);

/*
 * Sets up a store. Safe to run again: it never overwrites existing data.
 *
 *   php bin/install.php                    tables, default pages and the first admin
 *   php bin/install.php --demo=food        also adds sample food products
 *   php bin/install.php --demo=clothing    also adds sample clothing products
 *
 * Asks for the admin's details, or reads ADMIN_NAME, ADMIN_EMAIL, ADMIN_MOBILE and ADMIN_PASSWORD.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
if (!is_file("$root/vendor/autoload.php")) {
    exit("Run this first:  composer install --no-dev\n");
}
if (!is_file("$root/.env")) {
    file_put_contents("$root/.env", str_replace("APP_KEY=\n", 'APP_KEY=' . bin2hex(random_bytes(32)) . "\n", (string) file_get_contents("$root/.env.example")));
    chmod("$root/.env", 0640);
    exit("Created .env with a new secret key.\nFill in APP_URL and the DB_ values, then run this command again.\n");
}

$env = (string) file_get_contents("$root/.env");
if (preg_match('/^APP_KEY=[ \t]*\r?$/m', $env)) {
    file_put_contents("$root/.env", preg_replace('/^APP_KEY=[ \t]*\r?$/m', 'APP_KEY=' . bin2hex(random_bytes(32)), $env));
    echo "APP_KEY was empty, so a new one was added to .env.\n";
}

require "$root/app/bootstrap.php";

use App\Core\Crypto;
use App\Core\Database;
use App\Services\Auth;
use App\Services\Settings;
use App\Services\Stock;

function ask(string $variable, string $question, bool $hidden = false): string
{
    $value = getenv($variable);
    if ($value !== false && $value !== '') {
        return $value;
    }
    echo "$question: ";
    $tty = $hidden && stream_isatty(STDIN) && PHP_OS_FAMILY !== 'Windows';
    if ($tty) {
        shell_exec('stty -echo');
    }
    $answer = trim((string) fgets(STDIN));
    if ($tty) {
        shell_exec('stty echo');
        echo "\n";
    }
    return $answer;
}

function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

$demo = getopt('', ['demo:'])['demo'] ?? null;
$catalogues = require "$root/database/demo.php";
if ($demo !== null && !isset($catalogues[$demo])) {
    fail('--demo must be one of: ' . implode(', ', array_keys($catalogues)));
}

try {
    Crypto::key('check');
    Database::pdo();
} catch (Throwable $e) {
    fail('Check your .env file. ' . $e->getMessage());
}

$schema = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents("$root/database/schema.sql"));
foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
    Database::pdo()->exec($statement);
}
echo "Tables are ready.\n";

if (!Database::value('SELECT 1 FROM pages LIMIT 1')) {
    $note = 'Replace this text in Admin > Pages before you open the store.';
    foreach ([
        ['about-us', 'About us', 'about', "Tell customers who you are and what you make.\n\n$note"],
        ['delivery', 'Delivery', 'help', "Say where you deliver, how long it takes and what it costs.\n\n$note"],
        ['returns', 'Returns and refunds', 'help', "Say what can be returned, how soon, and how refunds are paid.\n\n$note"],
        ['privacy', 'Privacy policy', 'about', "Say what customer details you keep, why, and how to have them removed.\n\n$note"],
        ['terms', 'Terms of sale', 'about', "Set out the terms customers agree to when they order.\n\n$note"],
    ] as $i => [$slug, $title, $column, $body]) {
        Database::insert('pages', ['slug' => $slug, 'title' => $title, 'footer_column' => $column, 'body' => $body, 'sort_order' => $i]);
    }
    echo "Default pages added.\n";
}

if (!Database::value("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")) {
    echo "Create the first admin.\n";
    $name = ask('ADMIN_NAME', 'Name');
    $email = mb_strtolower(ask('ADMIN_EMAIL', 'Email'));
    $mobile = normalise_mobile(ask('ADMIN_MOBILE', 'Mobile number'));
    $password = ask('ADMIN_PASSWORD', 'Password (8 or more characters, with a number or symbol)', true);
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $mobile === null) {
        fail('The name, email or mobile number is not valid. Nothing was created; run the command again.');
    }
    if ($error = Auth::passwordError($password)) {
        fail("Password: $error");
    }
    Database::insert('users', [
        'name' => $name, 'email' => $email, 'mobile' => $mobile, 'role' => 'admin',
        'password_hash' => Auth::hash($password), 'email_verified_at' => date('Y-m-d H:i:s'),
    ]);
    echo "Admin created.\n";
}

if ($demo !== null) {
    if (Database::value('SELECT 1 FROM products LIMIT 1') || Database::value('SELECT 1 FROM categories LIMIT 1')) {
        fail('The sample catalogue was skipped because this store already has categories or products.');
    }
    $catalogue = $catalogues[$demo];
    Database::transaction(static function () use ($catalogue): void {
        Settings::save($catalogue['settings']);
        $ids = [];
        $position = 0;
        foreach ($catalogue['categories'] as $parent => $children) {
            $ids[$parent] = Database::insert('categories', ['name' => $parent, 'slug' => slugify($parent), 'sort_order' => ++$position]);
            foreach ($children as $i => $child) {
                $ids[$child] = Database::insert('categories', ['name' => $child, 'slug' => slugify($child), 'sort_order' => $i, 'parent_id' => $ids[$parent]]);
            }
        }
        foreach ($catalogue['products'] as [$name, $category, $brand, $image, $summary, $attributes, $variants, $featured]) {
            $id = Database::insert('products', [
                'category_id' => $ids[$category], 'name' => $name, 'slug' => slugify($name), 'brand' => $brand,
                'summary' => $summary, 'description' => '', 'is_featured' => (int) $featured,
            ]);
            Database::insert('product_images', ['product_id' => $id, 'path' => "assets/demo/$image.svg"]);
            foreach ($attributes as $key => $value) {
                Database::insert('product_attributes', ['product_id' => $id, 'name' => $key, 'value' => $value]);
            }
            foreach ($variants as $i => [$size, $colour, $price, $mrp, $stock]) {
                $variantId = Database::insert('product_variants', [
                    'product_id' => $id, 'sku' => strtoupper(slugify("$image $size $colour")), 'size' => $size, 'colour' => $colour,
                    'price' => $price, 'mrp' => $mrp, 'sort_order' => $i,
                ]);
                if ($stock > 0) {
                    Stock::change($variantId, $stock, 'Opening stock', null);
                }
            }
        }
    });
    echo "Sample $demo catalogue added.\n";
}

echo "Done. Admin sign-in: " . absolute_url('/admin/login') . "\n";
