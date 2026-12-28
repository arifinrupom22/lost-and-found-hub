<?php
/**
 * Seed the board with demonstration listings the first time the app runs.
 * Real reports are added alongside these; nothing here overwrites user data.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Store.php';

function hub_seed_items(): array
{
    $now = time();

    return [
        [
            'title'       => 'Black Wireless Earbuds',
            'status'      => 'Lost',
            'category'    => 'Electronics',
            'location'    => 'Near the library',
            'description' => 'Left a black charging case with two earbuds on the second-floor reading table. Case has a small scratch near the hinge.',
            'happened_on' => date('Y-m-d', $now - 86400 * 2),
            'image'       => 'https://images.unsplash.com/photo-1667178173387-7e0cb51c0b4f?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Student ID Card',
            'status'      => 'Found',
            'category'    => 'ID Cards',
            'location'    => 'Main academic building',
            'description' => 'Handed in at the security desk of the main academic building. Name on the card is partially worn.',
            'happened_on' => date('Y-m-d', $now - 86400 * 3),
            'image'       => 'https://images.unsplash.com/photo-1671376354112-6de3d08b97af?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Blue Backpack',
            'status'      => 'Lost',
            'category'    => 'Bags & Accessories',
            'location'    => 'Near the cafeteria',
            'description' => 'Navy blue backpack with a front zip pocket and a small pin. Probably left after lunch on the terrace.',
            'happened_on' => date('Y-m-d', $now - 86400 * 4),
            'image'       => 'https://images.unsplash.com/photo-1535982330050-f1c2fb79ff78?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Scientific Calculator',
            'status'      => 'Found',
            'category'    => 'Electronics',
            'location'    => 'Engineering block',
            'description' => 'Casio-style scientific calculator found on a lab bench in the engineering block. Works fine.',
            'happened_on' => date('Y-m-d', $now - 86400 * 5),
            'image'       => 'https://images.unsplash.com/photo-1757256137041-0aab889db199?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Stainless Steel Water Bottle',
            'status'      => 'Lost',
            'category'    => 'Other Items',
            'location'    => 'Near the sports ground',
            'description' => 'Plain silver bottle, 750ml, with a black lid. Left on the bench near the sports ground.',
            'happened_on' => date('Y-m-d', $now - 86400 * 6),
            'image'       => 'https://images.unsplash.com/photo-1632372903381-25a4872db53c?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Notes and Lecture Handouts',
            'status'      => 'Found',
            'category'    => 'Books & Notes',
            'location'    => 'Arts building lobby',
            'description' => 'A bundle of printed handouts tied with a red string, left on a bench in the arts building lobby.',
            'happened_on' => date('Y-m-d', $now - 86400 * 7),
            'image'       => 'https://images.unsplash.com/photo-1654124803525-fe9bcaa2de49?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Brown Leather Wallet',
            'status'      => 'Found',
            'category'    => 'Wallets',
            'location'    => 'Central library entrance',
            'description' => 'A brown wallet with two cards and some folded notes was handed in at the library entrance desk.',
            'happened_on' => date('Y-m-d', $now - 86400 * 8),
            'image'       => 'https://images.unsplash.com/photo-1621330396173-e41b1cafd17f?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Bike Key with Blue Tag',
            'status'      => 'Lost',
            'category'    => 'Keys',
            'location'    => 'Behind the CSE department',
            'description' => 'Single bike key on a blue plastic tag. Lost around the back of the CSE department building.',
            'happened_on' => date('Y-m-d', $now - 86400 * 9),
            'image'       => 'https://images.unsplash.com/photo-1582139329536-e7284fece509?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Grey Hoodie',
            'status'      => 'Found',
            'category'    => 'Bags & Accessories',
            'location'    => 'Behind the student centre',
            'description' => 'Grey hoodie with a small embroidered logo on the chest, found behind the student centre seating.',
            'happened_on' => date('Y-m-d', $now - 86400 * 10),
            'image'       => 'https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Power Bank',
            'status'      => 'Lost',
            'category'    => 'Electronics',
            'location'    => 'Exam hall B',
            'description' => 'Small black 10000mAh power bank with a short cable wrapped around it.',
            'happened_on' => date('Y-m-d', $now - 86400 * 11),
            'image'       => 'https://images.unsplash.com/photo-1611930022073-b7a4ba5fcccd?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'Calculus Textbook',
            'status'      => 'Found',
            'category'    => 'Books & Notes',
            'location'    => 'Reading room, level 2',
            'description' => 'A calculus textbook with a name written inside the front cover was left on a reading room desk.',
            'happened_on' => date('Y-m-d', $now - 86400 * 12),
            'image'       => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'title'       => 'AirPods Case',
            'status'      => 'Lost',
            'category'    => 'Electronics',
            'location'    => 'Bus stop gate 2',
            'description' => 'White AirPods case with a small sticker on the lid, left at the bus stop near gate 2.',
            'happened_on' => date('Y-m-d', $now - 86400 * 13),
            'image'       => 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?auto=format&fit=crop&w=900&q=80',
        ],
    ];
}

function hub_seed(): void
{
    $store = Store::instance();

    if ($store->countItems() > 0) {
        hub_refresh_demo_images($store);

        return;
    }

    $demoUser = $store->findUserByEmail('demo@niter.edu.bd');
    if ($demoUser === null) {
        $store->createUser('Campus Community', 'demo@niter.edu.bd', bin2hex(random_bytes(8)), 'DEMO-0001');
        $demoUser = $store->findUserByEmail('demo@niter.edu.bd');
    }
    $ownerId = $demoUser['id'] ?? null;

    foreach (hub_seed_items() as $index => $seed) {
        $createdAt = date('c', time() - $index * 86400);
        $store->createItem([
            'title'         => $seed['title'],
            'status'        => $seed['status'],
            'category'      => $seed['category'],
            'location'      => $seed['location'],
            'description'   => $seed['description'],
            'happened_on'   => $seed['happened_on'],
            'contact_name'  => 'Campus Community',
            'contact_email' => 'demo@niter.edu.bd',
            'image_path'    => $seed['image'],
            'owner_user_id' => $ownerId,
            'status_state'  => 'open',
            'created_at'    => $createdAt,
        ]);
    }
}

/**
 * Keep the demo photo URLs current when a hosted image is retired.
 * Only rows that still point at a known broken URL are touched.
 */
function hub_refresh_demo_images(Store $store): void
{
    $replacements = [
        'photo-1609592806596-b43bada2f9c7' => 'photo-1611930022073-b7a4ba5fcccd',
        'photo-1620109177184-e3df83d1111c' => 'photo-1621330396173-e41b1cafd17f',
    ];

    foreach ($store->listItems() as $item) {
        $path = (string) $item['image_path'];
        foreach ($replacements as $broken => $working) {
            if (str_contains($path, $broken)) {
                $store->updateItemImage((int) $item['id'], str_replace($broken, $working, $path), (string) $item['type']);
            }
        }
    }
}
