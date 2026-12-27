<?php

declare(strict_types=1);

/*
 * End-to-end test over HTTP. Needs a running local store with the food sample data,
 * APP_ENV=local and MESSAGE_DRIVER=log. It creates users and orders, so never use a live database.
 *
 *   ADMIN_EMAIL=... ADMIN_PASSWORD=... php tests/e2e.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Core\Env;
use App\Services\Settings;

if (!Env::logsMessages()) {
    exit("Refusing to run: this needs APP_ENV=local and MESSAGE_DRIVER=log.\n");
}
DB::run('DELETE FROM rate_limits');
Settings::save(['mobile_otp_enabled' => '0']);

final class Browser
{
    private string $jar;
    public int $status = 0;
    public string $body = '';
    public string $location = '';

    public function __construct()
    {
        $this->jar = (string) tempnam(sys_get_temp_dir(), 'e2e');
    }

    public function handle(string $path, ?array $post = null): CurlHandle
    {
        $curl = curl_init(Env::get('APP_URL') . $path);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_PROXY => '', CURLOPT_REFERER => Env::get('APP_URL') . $path]);
        if ($post !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, array_filter($post, 'is_object') ? $post : http_build_query($post));
        }
        return $curl;
    }

    public function read(CurlHandle $curl, string $raw): self
    {
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $this->location = preg_match('/^Location: (.*)$/mi', substr($raw, 0, $size), $m) ? trim($m[1]) : '';
        $this->body = substr($raw, $size);
        return $this;
    }

    public function get(string $path): self
    {
        $curl = $this->handle($path);
        return $this->read($curl, (string) curl_exec($curl));
    }

    public function token(string $page = '/contact'): string
    {
        preg_match('/name="_token" value="(\w+)"/', $this->get($page)->body, $m);
        return $m[1] ?? '';
    }

    public function post(string $path, array $data, string $formPage = '/login'): self
    {
        $curl = $this->handle($path, $data + ['_token' => $this->token($formPage)]);
        return $this->read($curl, (string) curl_exec($curl));
    }
}

$failed = 0;
function check(string $what, bool $ok): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo($ok ? '  ok    ' : '  FAIL  ') . $what . "\n";
}
function codeFor(string $to): string
{
    preg_match_all('/to ' . preg_quote($to, '/') . '\n(?:[^\n]*\n)?[^\n]*code is (\d{6})/', (string) file_get_contents(BASE_PATH . '/storage/logs/messages.log'), $m);
    return end($m[1]) ?: 'none';
}
function register(Browser $b, string $email, string $mobile): Browser
{
    $b->post('/register', ['name' => 'Test <b>Buyer</b>', 'email' => $email, 'mobile' => $mobile, 'password' => 'buyer-pass-1'], '/register');
    return $b->post('/verify', ['email_code' => codeFor($email), 'mobile_code' => ''], '/verify');
}
function addAddress(Browser $b): int
{
    $b->post('/account/addresses', ['name' => 'Test Buyer', 'mobile' => '9812345678', 'line1' => '1 Test Street', 'city' => 'Kochi', 'state' => 'Kerala', 'postcode' => '682001'], '/account/addresses');
    return (int) DB::value('SELECT MAX(id) FROM addresses');
}
$stockOf = static fn (int $id): int => (int) DB::value('SELECT stock FROM product_variants WHERE id = ?', [$id]);
$run = bin2hex(random_bytes(3));
$mobile = static fn (): string => '9' . random_int(100000000, 999999999);
$variant = DB::one("SELECT v.*, p.slug FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.sku = 'MANGO-200-G'");
$id = (int) $variant['id'];
DB::run('UPDATE product_variants SET stock = 40 WHERE id = ?', [$id]);

echo "Visitors\n";
$guest = new Browser();
foreach (['/', '/products', '/category/pickles', '/product/' . $variant['slug'], '/contact', '/page/about-us', '/login', '/register', '/forgot-password'] as $path) {
    check("$path opens", $guest->get($path)->status === 200);
}
check('search finds by word', str_contains($guest->get('/products?q=garlic')->body, 'Garlic Pickle') && !str_contains($guest->body, 'Banana Chips</h3>'));
check('filters combine', str_contains($guest->get('/products?' . http_build_query(['size' => ['200 g'], 'attr' => ['Spice level' => ['Hot']], 'max' => '100']))->body, '1 product'));
check('hostile search is harmless', $guest->get('/products?' . http_build_query(['q' => "'\"><script>x</script> OR 1=1 --", 'attr' => ["a' b" => ['x']], 'brand' => ["' OR ''='"]]))->status === 200 && !str_contains($guest->body, '<script>x'));
check('malformed parameters are harmless', $guest->get('/products?q[]=1&brand=x&attr=1&page=-5&min=abc&sort=zzz')->status === 200);
check('no .php addresses', $guest->get('/index.php')->status === 404);
foreach (['/cart', '/checkout', '/account', '/account/orders', '/admin', '/admin/users', '/admin/settings/store'] as $path) {
    check("$path needs sign-in", $guest->get($path)->status === 303);
}
$raw = $guest->handle('/login', ['login' => 'a@b.co', 'password' => 'x']);
check('forms need a CSRF token', $guest->read($raw, (string) curl_exec($raw))->status === 403 && str_contains($guest->body, 'expired'));

echo "Sign-up\n";
$buyer = new Browser();
$email = "buyer-$run@example.com";
$buyer->post('/cart/add', ['variant_id' => $id, 'quantity' => 2], '/product/' . $variant['slug']);
check('guest adding to cart is sent to sign in', $buyer->location === '/login');
$buyer->post('/register', ['name' => 'Test <b>Buyer</b>', 'email' => $email, 'mobile' => $mobile(), 'password' => 'buyer-pass-1'], '/register');
check('sign-up asks for the code', $buyer->location === '/verify');
check('no account before the code', DB::value('SELECT 1 FROM users WHERE email = ?', [$email]) === null);
$buyer->post('/verify', ['email_code' => '000000'], '/verify');
check('a wrong code is refused', $buyer->location === '/verify' && DB::value('SELECT 1 FROM users WHERE email = ?', [$email]) === null);
$buyer->post('/verify', ['email_code' => codeFor($email)], '/verify');
check('the right code creates the account and keeps the cart', $buyer->location === '/cart' && str_contains($buyer->get('/cart')->body, 'Cut Mango Pickle'));
check('names are escaped', str_contains($buyer->get('/account')->body, '&lt;b&gt;Buyer') && !str_contains($buyer->body, '<b>Buyer'));
check('customers cannot see the admin area', $buyer->get('/admin')->status === 404 && $buyer->get('/admin/settings/store')->status === 404);

echo "Ordering\n";
$address = addAddress($buyer);
$order = ['address_id' => $address, 'payment_method' => 'cod', 'total' => 1];
$buyer->post('/checkout', $order, '/checkout');
check('a stale total is refused', str_contains($buyer->get('/checkout')->body, 'review the new total'));
preg_match('/name="total" value="(\d+)"/', $buyer->body, $m);
$order['total'] = $m[1];
$buyer->post('/checkout', ['payment_method' => 'epayment'] + $order, '/checkout');
check('online payment is not accepted yet', str_contains($buyer->get('/checkout')->body, 'coming soon'));
$before = $stockOf($id);
$token = $buyer->token('/checkout');
$multi = curl_multi_init();
$pair = [$buyer->handle('/checkout', $order + ['_token' => $token]), $buyer->handle('/checkout', $order + ['_token' => $token])];
array_map(static fn ($c) => curl_multi_add_handle($multi, $c), $pair);
do { curl_multi_exec($multi, $active); curl_multi_select($multi, 0.1); } while ($active);
$userId = (int) DB::value('SELECT id FROM users WHERE email = ?', [$email]);
check('a double click makes one order', (int) DB::value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId]) === 1);
$placed = DB::one('SELECT * FROM orders WHERE user_id = ?', [$userId]);
check('order total is items plus delivery', $placed['total'] === 2 * $variant['price'] + 5000);
check('stock goes down', $stockOf($id) === $before - 2);
check('order page and history show it', $buyer->get('/account/orders/' . $placed['order_number'])->status === 200 && str_contains($buyer->get('/account/orders?q=mango')->body, $placed['order_number']));

echo "Privacy between customers\n";
$other = new Browser();
register($other, "other-$run@example.com", $mobile());
check('second customer signs up', $other->get('/account')->status === 200);
check('cannot open another order', $other->get('/account/orders/' . $placed['order_number'])->status === 404);
check('cannot cancel another order', $other->post("/account/orders/{$placed['order_number']}/cancel", [], '/account')->status === 404);
check('cannot open another address', $other->get("/account/addresses/$address")->status === 404);
$other->post("/account/addresses/$address/delete", [], '/account');
check('cannot delete another address', DB::value('SELECT 1 FROM addresses WHERE id = ?', [$address]) === 1);

echo "Last item race\n";
$otherAddress = addAddress($other);
$rare = (int) DB::value("SELECT id FROM product_variants WHERE sku = 'LIME-400-G'");
DB::run('UPDATE product_variants SET stock = 1 WHERE id = ?', [$rare]);
$multi = curl_multi_init();
foreach ([[$buyer, $address], [$other, $otherAddress]] as [$b, $a]) {
    $b->post('/cart/add', ['variant_id' => $rare, 'quantity' => 1], '/account');
    $token = $b->token('/checkout');
    preg_match('/name="total" value="(\d+)"/', $b->body, $m);
    curl_multi_add_handle($multi, $b->handle('/checkout', ['address_id' => $a, 'payment_method' => 'cod', 'total' => $m[1], '_token' => $token]));
}
do { curl_multi_exec($multi, $active); curl_multi_select($multi, 0.1); } while ($active);
check('only one of two buyers gets the last one', (int) DB::value('SELECT COUNT(*) FROM order_items WHERE variant_id = ? AND order_id > ?', [$rare, $placed['id']]) === 1 && $stockOf($rare) === 0);

echo "Admin\n";
$admin = new Browser();
$admin->post('/login', ['login' => getenv('ADMIN_EMAIL'), 'password' => getenv('ADMIN_PASSWORD'), 'admin' => '1'], '/admin/login');
check('admin signs in', $admin->location === '/admin');
foreach (['', '/search?q=mango', '/orders', '/orders?q=' . $placed['order_number'], "/orders/{$placed['id']}", "/orders/{$placed['id']}/print", '/products', '/products/new', '/products/1', '/categories', '/stock?show=low', "/stock/$id", '/reports', '/users?q=buyer', "/users/$userId", '/users/new', '/pages', '/pages/1', '/settings/store', '/settings/home', '/settings/company', '/settings/footer', '/settings/delivery', '/settings/messages', '/activity'] as $path) {
    check("/admin$path opens", $admin->get("/admin$path")->status === 200);
}
$move = static fn (int $order, string $to, array $extra = []) => $admin->post("/admin/orders/$order/status", ['status' => $to] + $extra, '/admin');
$move($placed['id'], 'delivered');
check('steps cannot be skipped', DB::value('SELECT status FROM orders WHERE id = ?', [$placed['id']]) === 'pending');
foreach (['confirmed', 'packed', 'dispatched', 'out_for_delivery', 'delivered'] as $step) {
    $move($placed['id'], $step, ['courier' => 'Test Courier', 'tracking_number' => 'TRK1']);
    check("order becomes $step", DB::value('SELECT status FROM orders WHERE id = ?', [$placed['id']]) === $step);
}
check('delivery marks cash as paid', DB::value('SELECT payment_status FROM orders WHERE id = ?', [$placed['id']]) === 'paid');
check('customer sees tracking', str_contains($buyer->get('/account/orders/' . $placed['order_number'])->body, 'TRK1'));
$lastOrder = (int) DB::value('SELECT MAX(id) FROM orders');
$move($lastOrder, 'cancelled');
check('cancelling returns the stock', $stockOf($rare) === 1);
$admin->post("/admin/stock/$rare", ['change' => '5', 'reason' => 'Test'], '/admin');
check('stock can be added', $stockOf($rare) === 6);
$admin->post("/admin/stock/$rare", ['change' => '-99', 'reason' => 'Test'], '/admin');
check('stock cannot go below zero', $stockOf($rare) === 6);

$png = tempnam(sys_get_temp_dir(), 'img');
imagepng(imagecreatetruecolor(60, 40), $png);
$fake = tempnam(sys_get_temp_dir(), 'bad');
file_put_contents($fake, 'GIF89a<?php echo 1;');
$details = ['name' => "Test <script>alert(1)</script> $run", 'category_id' => '1', 'is_active' => '1', 'attributes' => "Colour: Red\nbad line"];
$admin->post('/admin/products/new', ['name' => ''] + $details, '/admin');
check('a product needs a name', $admin->status === 422);
$admin->post('/admin/products/new', $details, '/admin');
$new = DB::one('SELECT * FROM products ORDER BY id DESC LIMIT 1');
$edit = "/admin/products/{$new['id']}";
check('details save on their own', $admin->status === 303 && str_starts_with($admin->location, $edit) && $admin->get($edit)->status === 200);
check('a product without a price is not listed', !str_contains($guest->get('/products?q=' . $run)->body, $new['slug']));
$options = ['variants' => [['sku' => '', 'price' => '12.50', 'stock' => '3', 'is_active' => '1']]];
$admin->post("$edit/options", ['variants' => [['price' => '0', 'size' => 'Big']]], $edit);
check('a bad price is refused and kept on screen', $admin->status === 422 && str_contains($admin->body, 'price above zero') && str_contains($admin->body, 'value="Big"'));
$admin->post("$edit/options", $options, $edit);
$option = DB::one('SELECT * FROM product_variants WHERE product_id = ?', [$new['id']]);
check('options save on their own', $option['price'] === 1250 && $option['stock'] === 3 && str_contains($guest->get('/products?q=' . $run)->body, $new['slug']));
$file = static fn (string $path): CURLFile => new CURLFile($path, 'image/png', 'shell.php');
$imagesOf = static fn (): array => DB::all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$new['id']]);
$admin->post("$edit/images", ['images[0]' => $file($png), 'images[1]' => $file($fake)], $edit);
check('a disguised file is refused, and nothing half-saved', str_contains($admin->get($edit)->body, 'JPG, PNG or WebP image') && $imagesOf() === []);
$admin->post("$edit/images", ['images[0]' => $file($png), 'images[1]' => $file($png), 'images[2]' => $file($png)], $edit);
$images = $imagesOf();
check('several images save at once as WebP under random names', count($images) === 3 && (bool) preg_match('#^uploads/[0-9a-f]{32}\.webp$#', $images[0]['path']) && $guest->get('/' . $images[0]['path'])->status === 200);
check('customers see every image', substr_count($guest->get('/product/' . $new['slug'])->body, 'data-thumb=') === 3);
$admin->post("$edit/images/{$images[2]['id']}", ['action' => 'main'], $edit);
check('the main image can be changed', $imagesOf()[0]['id'] === $images[2]['id']);
$admin->post("$edit/images/{$images[0]['id']}", ['action' => 'replace', 'image' => $file($png)], $edit);
$path = DB::value('SELECT path FROM product_images WHERE id = ?', [$images[0]['id']]);
check('a cropped copy replaces the old file', $path !== $images[0]['path'] && !is_file(BASE_PATH . '/public/' . $images[0]['path']));
$admin->post("$edit/images/{$images[1]['id']}", ['action' => 'remove'], $edit);
check('one image can be removed', count($imagesOf()) === 2 && !is_file(BASE_PATH . '/public/' . $images[1]['path']));
check('images cannot be changed through another product', $admin->post("/admin/products/1/images/{$images[0]['id']}", ['action' => 'remove'], $edit)->status === 404);
$many = [];
for ($i = 0; $i < 7; $i++) {
    $many["images[$i]"] = $file($png);
}
$admin->post("$edit/images", $many, $edit);
check('no more than 8 images', count($imagesOf()) === 2);
check('product names are escaped', !str_contains($guest->get('/product/' . $new['slug'])->body, '<script>alert'));
$admin->post("/admin/products/{$new['id']}/delete", [], '/admin');
check('product and image are deleted', !is_file(BASE_PATH . '/public/' . $path) && $imagesOf() === []);

DB::run("UPDATE users SET name = '=1+1' WHERE id = ?", [$userId]);
check('CSV export neutralises formulas', str_contains($admin->get('/admin/reports/export?type=orders')->body, "'=1+1"));

$staffEmail = "staff-$run@example.com";
$admin->post('/admin/users/new', ['name' => 'Staff', 'email' => $staffEmail, 'mobile' => $mobile(), 'role' => 'staff', 'password' => 'staff-pass-1'], '/admin/users/new');
$staff = new Browser();
$staff->post('/login', ['login' => $staffEmail, 'password' => 'staff-pass-1']);
check('staff see orders but not users or settings', $staff->get('/admin/orders')->status === 200 && $staff->get('/admin/users')->status === 403 && $staff->get('/admin/settings/store')->status === 403);
$staffId = (int) DB::value('SELECT id FROM users WHERE email = ?', [$staffEmail]);
$admin->post("/admin/users/$staffId", ['role' => 'staff'], '/admin');
check('blocking signs a user out at once', $staff->get('/admin/orders')->status === 303);

echo "Settings and mobile codes\n";
$original = array_map(setting(...), array_combine($keys = ['store_name', 'store_title', 'store_description', 'theme', 'currency_symbol', 'country_code', 'order_prefix'], $keys));
$fields = ['store_title' => 'T', 'theme' => 'leaf', 'currency_symbol' => '₹', 'country_code' => '91', 'order_prefix' => 'ORD'];
$admin->post('/admin/settings/store', ['store_name' => "Shop & Co $run"] + $fields, '/admin');
check('the store can be renamed', str_contains($guest->get('/')->body, "Shop &amp; Co $run") && str_contains($guest->body, 'data-theme="leaf"'));
Settings::save($original);
$messages = ['smtp_port' => '587', 'smtp_security' => 'tls', 'sms_method' => 'POST', 'sms_format' => 'json', 'mobile_otp_enabled' => '1'];
$admin->post('/admin/settings/messages', $messages, '/admin');
check('mobile codes need an SMS API first', !str_contains($guest->get('/register')->body, 'code by SMS'));
$admin->post('/admin/settings/messages', $messages + ['sms_url' => 'https://sms.example.com/?key=TOPSECRET', 'sms_body' => '{}'], '/admin');
check('mobile codes can be turned on', str_contains($guest->get('/register')->body, 'code by SMS'));
check('saved secrets are hidden and encrypted', !str_contains($admin->get('/admin/settings/messages')->body, 'TOPSECRET') && !str_contains((string) DB::value("SELECT value FROM settings WHERE name = 'sms_url'"), 'TOPSECRET'));
$third = new Browser();
$thirdEmail = "third-$run@example.com";
$thirdMobile = $mobile();
register($third, $thirdEmail, $thirdMobile);
check('email code alone is not enough', DB::value('SELECT 1 FROM users WHERE email = ?', [$thirdEmail]) === null);
$third->post('/verify', ['mobile_code' => codeFor('+91' . $thirdMobile)], '/verify');
check('both codes create the account', DB::value('SELECT mobile_verified_at IS NOT NULL FROM users WHERE email = ?', [$thirdEmail]) === 1);
DB::run("DELETE FROM settings WHERE name LIKE 'sms\_%' OR name = 'mobile_otp_enabled'");

echo "Passwords\n";
$reset = new Browser();
$reset->post('/forgot-password', ['email' => "nobody-$run@example.com"], '/forgot-password');
check('reset does not reveal unknown emails', $reset->location === '/reset-password');
$reset->post('/forgot-password', ['email' => $thirdEmail], '/forgot-password');
$reset->post('/reset-password', ['code' => codeFor($thirdEmail), 'password' => 'changed-pass-2'], '/reset-password');
check('reset signs out old sessions', $reset->location === '/login' && $third->get('/account')->status === 303);
$reset->post('/login', ['login' => $thirdMobile, 'password' => 'changed-pass-2']);
check('new password works, using the mobile number', $reset->get('/account')->status === 200);
$guesser = new Browser();
for ($i = 0; $i < 9; $i++) {
    $guesser->post('/login', ['login' => $email, 'password' => "wrong-$i"]);
}
check('repeated guesses are locked out', str_contains($guesser->get('/login')->body, 'Too many attempts'));
DB::run('DELETE FROM rate_limits');

echo $failed ? "\n$failed check(s) failed.\n" : "\nAll checks passed.\n";
exit($failed ? 1 : 0);
