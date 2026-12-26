<?php

declare(strict_types=1);

/*
 * Sample catalogues for trying the store out. Names, prices and stock are invented.
 * variant: [size, colour, price, mrp, stock] with prices in paise
 */
return [
    'food' => [
        'settings' => [
            'store_name' => 'Pickle Pantry', 'store_title' => 'Pickle Pantry - Homestyle pickles and foods', 'store_description' => 'Homestyle pickles, snacks and spices delivered to your door.',
            'hero_title' => 'Homestyle pickles, packed fresh', 'hero_text' => 'Small batches of pickles, snacks and spices. Pay cash when they arrive.', 'label_search' => 'Search pickles, snacks and spices',
            'label_size' => 'Pack size', 'theme' => 'amber',
        ],
        'categories' => ['Pickles' => ['Vegetable pickles', 'Fruit pickles'], 'Snacks' => [], 'Spices' => [], 'Honey and jaggery' => []],
        'products' => [
            ['Cut Mango Pickle', 'Fruit pickles', 'Pickle Pantry', 'mango', 'Raw mango pieces in a red chilli and mustard masala.', ['Spice level' => 'Hot', 'Oil' => 'Sesame', 'Shelf life' => '9 months'], [['200 g', '', 9500, 11000, 40], ['400 g', '', 17500, 20000, 35], ['1 kg', '', 39900, 45000, 12]], true],
            ['Lime Pickle', 'Fruit pickles', 'Pickle Pantry', 'lime', 'Tangy limes matured in salt, chilli and asafoetida.', ['Spice level' => 'Medium', 'Oil' => 'Sesame', 'Shelf life' => '12 months'], [['200 g', '', 8500, 0, 30], ['400 g', '', 15500, 17000, 4]], true],
            ['Garlic Pickle', 'Vegetable pickles', 'Pickle Pantry', 'garlic', 'Whole garlic cloves slow-cooked with tamarind.', ['Spice level' => 'Medium', 'Oil' => 'Sesame', 'Shelf life' => '9 months'], [['200 g', '', 12000, 13500, 25], ['400 g', '', 22500, 25000, 18]], true],
            ['Green Chilli Pickle', 'Vegetable pickles', 'Village Kitchen', 'chilli', 'Green chillies split and stuffed with mustard masala.', ['Spice level' => 'Extra hot', 'Oil' => 'Mustard', 'Shelf life' => '6 months'], [['200 g', '', 9000, 0, 0], ['400 g', '', 16500, 0, 14]], false],
            ['Mixed Vegetable Pickle', 'Vegetable pickles', 'Village Kitchen', 'mixed', 'Carrot, mango, lime and chilli in one jar.', ['Spice level' => 'Medium', 'Oil' => 'Mustard', 'Shelf life' => '9 months'], [['200 g', '', 8900, 9900, 50], ['400 g', '', 16500, 18500, 22]], true],
            ['Gooseberry Pickle', 'Fruit pickles', 'Village Kitchen', 'gooseberry', 'Amla pieces in a mild spiced brine.', ['Spice level' => 'Mild', 'Oil' => 'Sesame', 'Shelf life' => '9 months'], [['200 g', '', 9900, 0, 20], ['400 g', '', 18500, 0, 9]], false],
            ['Banana Chips', 'Snacks', 'Coastal Crisps', 'banana-chips', 'Thin nendran banana chips fried in coconut oil.', ['Oil' => 'Coconut', 'Shelf life' => '2 months'], [['250 g', '', 14000, 15000, 60], ['500 g', '', 27000, 30000, 28]], true],
            ['Rice Murukku', 'Snacks', 'Coastal Crisps', 'murukku', 'Crunchy rice flour spirals with cumin and sesame.', ['Oil' => 'Coconut', 'Shelf life' => '2 months'], [['200 g', '', 8000, 0, 45]], false],
            ['Red Chilli Powder', 'Spices', 'Village Kitchen', 'chilli-powder', 'Sun-dried chillies, stone ground.', ['Spice level' => 'Hot', 'Shelf life' => '12 months'], [['100 g', '', 6000, 0, 70], ['250 g', '', 13500, 15000, 33]], false],
            ['Sambar Powder', 'Spices', 'Village Kitchen', 'sambar', 'Roasted coriander, lentils and spices, ready for sambar.', ['Spice level' => 'Medium', 'Shelf life' => '12 months'], [['100 g', '', 5500, 0, 70], ['250 g', '', 12500, 14000, 3]], true],
            ['Forest Honey', 'Honey and jaggery', 'Pickle Pantry', 'honey', 'Raw, unheated honey, strained by hand.', ['Shelf life' => '18 months'], [['250 g', '', 24000, 27500, 16], ['500 g', '', 45000, 52000, 8]], false],
            ['Palm Jaggery', 'Honey and jaggery', 'Pickle Pantry', 'jaggery', 'Dark palm jaggery for sweets and coffee.', ['Shelf life' => '12 months'], [['500 g', '', 21000, 0, 19]], false],
        ],
    ],
    'clothing' => [
        'settings' => [
            'store_name' => 'Thread House', 'store_title' => 'Thread House - Readymades and dress materials', 'store_description' => 'Readymade clothing and dress materials for the whole family.',
            'hero_title' => 'Readymades and dress materials', 'hero_text' => 'Ready to wear or ready to stitch. Pay cash when it arrives.', 'label_search' => 'Search shirts, kurtas and fabrics',
            'label_size' => 'Size', 'theme' => 'indigo',
        ],
        'categories' => ['Men' => ['Shirts', 'T-shirts'], 'Women' => ['Kurtas', 'Dresses', 'Sarees'], 'Dress materials' => ['Unstitched sets', 'Fabric by the metre']],
        'products' => [
            ['Oxford Cotton Shirt', 'Shirts', 'Thread House', 'shirt', 'Half-sleeve cotton shirt with a button-down collar.', ['Fabric' => 'Cotton', 'Fit' => 'Regular', 'Care' => 'Machine wash'], [['M', 'Blue', 89900, 129900, 14], ['L', 'Blue', 89900, 129900, 9], ['XL', 'Blue', 92900, 129900, 3]], true],
            ['Everyday T-shirt', 'T-shirts', 'Plainline', 'tshirt', 'Soft jersey T-shirt that keeps its shape.', ['Fabric' => 'Cotton', 'Fit' => 'Slim', 'Care' => 'Machine wash'], [['S', 'Charcoal', 39900, 49900, 25], ['M', 'Charcoal', 39900, 49900, 30], ['L', 'Charcoal', 39900, 49900, 0]], true],
            ['Embroidered Kurta', 'Kurtas', 'Thread House', 'kurta', 'Straight-cut kurta with a gold thread placket.', ['Fabric' => 'Rayon', 'Fit' => 'Regular', 'Care' => 'Hand wash'], [['S', 'Rose', 119900, 159900, 7], ['M', 'Rose', 119900, 159900, 11], ['L', 'Rose', 119900, 159900, 6]], true],
            ['Belted Day Dress', 'Dresses', 'Plainline', 'dress', 'Printed knee-length dress with a waist band.', ['Fabric' => 'Cotton', 'Fit' => 'Regular', 'Care' => 'Machine wash'], [['S', 'Teal', 139900, 0, 5], ['M', 'Teal', 139900, 0, 8]], false],
            ['Zari Border Saree', 'Sarees', 'Loom Lane', 'saree', 'Art silk saree with a woven border and blouse piece.', ['Fabric' => 'Art silk', 'Care' => 'Dry clean'], [['5.5 m', 'Maroon', 249900, 299900, 10]], true],
            ['Printed Churidar Set', 'Unstitched sets', 'Loom Lane', 'churidar-set', 'Top, bottom and dupatta material, ready to stitch.', ['Fabric' => 'Cotton', 'Care' => 'Hand wash'], [['3-piece', 'Coral', 109900, 139900, 17]], true],
            ['Block Print Cotton', 'Fabric by the metre', 'Loom Lane', 'cotton-fabric', 'Hand block printed cotton, 44 inches wide.', ['Fabric' => 'Cotton', 'Care' => 'Hand wash'], [['1 m', 'Green', 22000, 0, 80], ['2.5 m', 'Green', 52000, 55000, 30]], false],
            ['Brocade Silk Blend', 'Fabric by the metre', 'Loom Lane', 'silk-fabric', 'Festive brocade for blouses and lehengas.', ['Fabric' => 'Silk blend', 'Care' => 'Dry clean'], [['1 m', 'Purple', 64000, 72000, 4]], false],
            ['Plain Linen', 'Fabric by the metre', 'Thread House', 'linen-fabric', 'Breathable linen for shirts and trousers.', ['Fabric' => 'Linen', 'Care' => 'Machine wash'], [['1 m', 'Beige', 48000, 0, 40], ['2.5 m', 'Beige', 115000, 120000, 15]], true],
        ],
    ],
];
