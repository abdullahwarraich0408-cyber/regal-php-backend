<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mappers.php';
require_once __DIR__ . '/data/demo_data.php';

if (!function_exists('generateUuid4')) {
    function generateUuid4(): string {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

class MySqlBookingStorage {
    public function create(array $input): array {
        $id = generateUuid4();
        $columns = Mappers::bookingInputToColumns($input);
        $conn = Database::getConnection();

        $sql = "INSERT INTO bookings (
            id, status, event_type, preferred_date, alternative_date, event_location,
            area, guest_count, venue_type, setup_time, theme, services_needed,
            budget_range, inspiration_notes, full_name, email, phone,
            preferred_contact_method, message, consent
        ) VALUES (
            :id, 'new', :event_type, :preferred_date, :alternative_date, :event_location,
            :area, :guest_count, :venue_type, :setup_time, :theme, :services_needed,
            :budget_range, :inspiration_notes, :full_name, :email, :phone,
            :preferred_contact_method, :message, :consent
        )";

        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function findAll(): array {
        $conn = Database::getConnection();
        $stmt = $conn->query("SELECT * FROM bookings ORDER BY created_at DESC");
        $rows = $stmt->fetchAll();
        return array_map(['Mappers', 'rowToBooking'], $rows);
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToBooking($row) : null;
    }

    public function updateStatus(string $id, string $status): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $stmt->execute(['id' => $id, 'status' => $status]);

        if ($stmt->rowCount() === 0) {
            // Check if it exists anyway, rowCount can be 0 if the status didn't change
            $exists = $this->findById($id);
            return $exists ?: null;
        }

        return $this->findById($id);
    }
}

class EventTypeStorage {
    private function sortItems(array $items): array {
        usort($items, function($a, $b) {
            if ($a['sortOrder'] !== $b['sortOrder']) {
                return $a['sortOrder'] - $b['sortOrder'];
            }
            return strcmp($a['name'], $b['name']);
        });
        return $items;
    }

    public function findAll(array $options = []): array {
        $publishedOnly = !empty($options['publishedOnly']);
        $conn = Database::getConnection();

        if ($publishedOnly) {
            $stmt = $conn->query("SELECT * FROM event_types WHERE published = 1 ORDER BY sort_order ASC, name ASC");
        } else {
            $stmt = $conn->query("SELECT * FROM event_types ORDER BY sort_order ASC, name ASC");
        }

        $rows = $stmt->fetchAll();
        return $this->sortItems(array_map(['Mappers', 'rowToEventType'], $rows));
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM event_types WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToEventType($row) : null;
    }

    public function findByName(string $name): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM event_types WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToEventType($row) : null;
    }

    public function create(array $input): array {
        $id = generateUuid4();
        $columns = Mappers::eventTypeInputToColumns($input);
        $conn = Database::getConnection();

        $sql = "INSERT INTO event_types (id, name, icon, published, sort_order)
                VALUES (:id, :name, :icon, :published, :sort_order)";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function update(string $id, array $input): ?array {
        $current = $this->findById($id);
        if (!$current) {
            return null;
        }

        $merged = array_merge([
            'name' => $current['name'],
            'icon' => $current['icon'],
            'published' => $current['published'],
            'sortOrder' => $current['sortOrder']
        ], $input);

        $columns = Mappers::eventTypeInputToColumns($merged);
        $conn = Database::getConnection();

        $sql = "UPDATE event_types
                SET name = :name, icon = :icon, published = :published, sort_order = :sort_order
                WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function remove(string $id): bool {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("DELETE FROM event_types WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function clearAll(): bool {
        $conn = Database::getConnection();
        $conn->exec("DELETE FROM event_types");
        return true;
    }

    public function seedDemo(): array {
        $existing = $this->findAll();
        if (count($existing) > 0) {
            return [
                'ok' => false,
                'error' => "Event types already exist. Clear them first to load demo data."
            ];
        }

        $created = [];
        foreach (DEMO_EVENT_TYPES as $item) {
            $created[] = $this->create($item);
        }

        return ['ok' => true, 'items' => $created];
    }
}

class ServiceStorage {
    private function sortItems(array $items): array {
        usort($items, function($a, $b) {
            if ($a['sortOrder'] !== $b['sortOrder']) {
                return $a['sortOrder'] - $b['sortOrder'];
            }
            return strcmp($a['title'], $b['title']);
        });
        return $items;
    }

    public function findAll(array $options = []): array {
        $publishedOnly = !empty($options['publishedOnly']);
        $conn = Database::getConnection();

        if ($publishedOnly) {
            $stmt = $conn->query("SELECT * FROM services WHERE published = 1 ORDER BY sort_order ASC, title ASC");
        } else {
            $stmt = $conn->query("SELECT * FROM services ORDER BY sort_order ASC, title ASC");
        }

        $rows = $stmt->fetchAll();
        return $this->sortItems(array_map(['Mappers', 'rowToService'], $rows));
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM services WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToService($row) : null;
    }

    public function findBySlug(string $slug): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM services WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToService($row) : null;
    }

    public function create(array $input): array {
        $id = generateUuid4();
        if (empty($input['slug'])) {
            require_once __DIR__ . '/validators.php';
            $input['slug'] = Validators::slugify($input['title']);
        }
        $columns = Mappers::serviceInputToColumns($input);
        $conn = Database::getConnection();

        $sql = "INSERT INTO services (
                    id, slug, title, icon, best_for, short_description, long_description,
                    highlights, published, sort_order
                ) VALUES (
                    :id, :slug, :title, :icon, :best_for, :short_description, :long_description,
                    :highlights, :published, :sort_order
                )";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function update(string $idOrSlug, array $input): ?array {
        $current = $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
        if (!$current) {
            return null;
        }

        $merged = [
            'slug' => $input['slug'] ?? $current['slug'],
            'title' => $input['title'] ?? $current['title'],
            'icon' => $input['icon'] ?? $current['icon'],
            'bestFor' => $input['bestFor'] ?? $current['bestFor'],
            'shortDescription' => $input['shortDescription'] ?? $current['short'],
            'longDescription' => $input['longDescription'] ?? $current['long'],
            'highlights' => $input['highlights'] ?? $current['highlights'],
            'published' => $input['published'] ?? $current['published'],
            'sortOrder' => $input['sortOrder'] ?? $current['sortOrder']
        ];

        $columns = Mappers::serviceInputToColumns($merged);
        $conn = Database::getConnection();

        $sql = "UPDATE services
                SET slug = :slug, title = :title, icon = :icon, best_for = :best_for,
                    short_description = :short_description, long_description = :long_description,
                    highlights = :highlights, published = :published, sort_order = :sort_order
                WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $current['id']], $columns));

        return $this->findById($current['id']);
    }

    public function remove(string $idOrSlug): bool {
        $current = $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
        if (!$current) {
            return false;
        }
        $conn = Database::getConnection();
        $stmt = $conn->prepare("DELETE FROM services WHERE id = :id");
        $stmt->execute(['id' => $current['id']]);
        return $stmt->rowCount() > 0;
    }

    public function clearAll(): bool {
        $conn = Database::getConnection();
        $conn->exec("DELETE FROM services");
        return true;
    }

    public function seedDemo(): array {
        $existing = $this->findAll();
        if (count($existing) > 0) {
            return [
                'ok' => false,
                'error' => "Services already exist. Clear them first to load demo data."
            ];
        }

        $created = [];
        foreach (DEMO_SERVICES as $item) {
            $created[] = $this->create($item);
        }

        return ['ok' => true, 'items' => $created];
    }
}

class PortfolioStorage {
    private function sortItems(array $items): array {
        usort($items, function($a, $b) {
            if ($a['sortOrder'] !== $b['sortOrder']) {
                return $a['sortOrder'] - $b['sortOrder'];
            }
            return strtotime($b['createdAt']) - strtotime($a['createdAt']);
        });
        return $items;
    }

    public function findAll(array $options = []): array {
        $publishedOnly = !empty($options['publishedOnly']);
        $conn = Database::getConnection();

        if ($publishedOnly) {
            $stmt = $conn->query("SELECT * FROM portfolio WHERE published = 1 ORDER BY sort_order ASC, created_at DESC");
        } else {
            $stmt = $conn->query("SELECT * FROM portfolio ORDER BY sort_order ASC, created_at DESC");
        }

        $rows = $stmt->fetchAll();
        return $this->sortItems(array_map(['Mappers', 'rowToPortfolio'], $rows));
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM portfolio WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToPortfolio($row) : null;
    }

    public function findBySlug(string $slug): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM portfolio WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToPortfolio($row) : null;
    }

    public function create(array $input): array {
        $id = generateUuid4();
        if (empty($input['slug'])) {
            require_once __DIR__ . '/validators.php';
            $input['slug'] = substr(Validators::slugify($input['title']), 0, 100);
        }
        $columns = Mappers::portfolioInputToColumns($input);
        $conn = Database::getConnection();

        $sql = "INSERT INTO portfolio (
                    id, slug, title, category, cover_image_url, gallery, client_name,
                    description, highlights, instagram_url, palette, published, sort_order
                ) VALUES (
                    :id, :slug, :title, :category, :cover_image_url, :gallery, :client_name,
                    :description, :highlights, :instagram_url, :palette, :published, :sort_order
                )";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function update(string $idOrSlug, array $input): ?array {
        $current = $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
        if (!$current) {
            return null;
        }

        $merged = [
            'slug' => $input['slug'] ?? $current['slug'],
            'title' => $input['title'] ?? $current['title'],
            'category' => $input['category'] ?? $current['category'],
            'imageUrl' => $input['imageUrl'] ?? $current['imageUrl'],
            'gallery' => $input['gallery'] ?? $current['gallery'],
            'clientName' => $input['clientName'] ?? $current['clientName'],
            'description' => $input['description'] ?? $current['description'],
            'highlights' => $input['highlights'] ?? $current['highlights'],
            'instagramUrl' => $input['instagramUrl'] ?? $current['instagramUrl'],
            'palette' => $input['palette'] ?? $current['palette'],
            'published' => $input['published'] ?? $current['published'],
            'sortOrder' => $input['sortOrder'] ?? $current['sortOrder']
        ];

        $columns = Mappers::portfolioInputToColumns($merged);
        $conn = Database::getConnection();

        $sql = "UPDATE portfolio
                SET slug = :slug, title = :title, category = :category,
                    cover_image_url = :cover_image_url, gallery = :gallery,
                    client_name = :client_name, description = :description,
                    highlights = :highlights, instagram_url = :instagram_url,
                    palette = :palette, published = :published, sort_order = :sort_order
                WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $current['id']], $columns));

        return $this->findById($current['id']);
    }

    public function remove(string $idOrSlug): bool {
        $current = $this->findById($idOrSlug) ?? $this->findBySlug($idOrSlug);
        if (!$current) {
            return false;
        }
        $conn = Database::getConnection();
        $stmt = $conn->prepare("DELETE FROM portfolio WHERE id = :id");
        $stmt->execute(['id' => $current['id']]);
        return $stmt->rowCount() > 0;
    }

    public function clearAll(): bool {
        $conn = Database::getConnection();
        $conn->exec("DELETE FROM portfolio");
        return true;
    }

    public function seedDemo(): array {
        $existing = $this->findAll();
        if (count($existing) > 0) {
            return [
                'ok' => false,
                'error' => "Portfolio already has items. Clear them first to load demo data."
            ];
        }

        $created = [];
        foreach (DEMO_PORTFOLIO_ITEMS as $item) {
            $created[] = $this->create($item);
        }

        return ['ok' => true, 'items' => $created];
    }
}

class TestimonialStorage {
    private function sortItems(array $items): array {
        usort($items, function($a, $b) {
            if ($a['sortOrder'] !== $b['sortOrder']) {
                return $a['sortOrder'] - $b['sortOrder'];
            }
            return strcmp($a['name'], $b['name']);
        });
        return $items;
    }

    public function findAll(array $options = []): array {
        $publishedOnly = !empty($options['publishedOnly']);
        $conn = Database::getConnection();

        if ($publishedOnly) {
            $stmt = $conn->query("SELECT * FROM testimonials WHERE published = 1 ORDER BY sort_order ASC, created_at DESC");
        } else {
            $stmt = $conn->query("SELECT * FROM testimonials ORDER BY sort_order ASC, created_at DESC");
        }

        $rows = $stmt->fetchAll();
        return $this->sortItems(array_map(['Mappers', 'rowToTestimonial'], $rows));
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM testimonials WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToTestimonial($row) : null;
    }

    public function create(array $input): array {
        $id = generateUuid4();
        $columns = Mappers::testimonialInputToColumns($input);
        $conn = Database::getConnection();

        $sql = "INSERT INTO testimonials (id, quote, name, event, rating, source, published, sort_order)
                VALUES (:id, :quote, :name, :event, :rating, :source, :published, :sort_order)";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function update(string $id, array $input): ?array {
        $current = $this->findById($id);
        if (!$current) {
            return null;
        }

        $merged = [
            'quote' => $input['quote'] ?? $current['quote'],
            'name' => $input['name'] ?? $current['name'],
            'event' => $input['event'] ?? $current['event'],
            'rating' => $input['rating'] ?? $current['rating'],
            'source' => $input['source'] ?? $current['source'],
            'published' => $input['published'] ?? $current['published'],
            'sortOrder' => $input['sortOrder'] ?? $current['sortOrder']
        ];

        $columns = Mappers::testimonialInputToColumns($merged);
        $conn = Database::getConnection();

        $sql = "UPDATE testimonials
                SET quote = :quote, name = :name, event = :event, rating = :rating,
                    source = :source, published = :published, sort_order = :sort_order
                WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(array_merge(['id' => $id], $columns));

        return $this->findById($id);
    }

    public function remove(string $id): bool {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("DELETE FROM testimonials WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function clearAll(): bool {
        $conn = Database::getConnection();
        $conn->exec("DELETE FROM testimonials");
        return true;
    }

    public function seedDemo(): array {
        $existing = $this->findAll();
        if (count($existing) > 0) {
            return [
                'ok' => false,
                'error' => "Testimonials already exist. Clear them first to load demo data."
            ];
        }

        $created = [];
        foreach (DEMO_TESTIMONIALS as $item) {
            $created[] = $this->create($item);
        }

        return ['ok' => true, 'items' => $created];
    }
}

class EnquiryStorage {
    public function findAll(): array {
        $conn = Database::getConnection();
        $stmt = $conn->query("SELECT * FROM enquiries ORDER BY created_at DESC");
        $rows = $stmt->fetchAll();
        return array_map(['Mappers', 'rowToEnquiry'], $rows);
    }

    public function findById(string $id): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("SELECT * FROM enquiries WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Mappers::rowToEnquiry($row) : null;
    }

    public function create(array $input): array {
        $id = generateUuid4();
        $conn = Database::getConnection();

        $sql = "INSERT INTO enquiries (id, full_name, phone, event_type, event_date, source, status)
                VALUES (:id, :full_name, :phone, :event_type, :event_date, :source, 'new')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'full_name' => $input['fullName'],
            'phone' => $input['phone'],
            'event_type' => $input['eventType'],
            'event_date' => $input['eventDate'],
            'source' => $input['source'] ?? 'website'
        ]);

        return $this->findById($id);
    }

    public function updateStatus(string $id, string $status): ?array {
        $conn = Database::getConnection();
        $stmt = $conn->prepare("UPDATE enquiries SET status = :status WHERE id = :id");
        $stmt->execute(['id' => $id, 'status' => $status]);

        if ($stmt->rowCount() === 0) {
            $exists = $this->findById($id);
            return $exists ?: null;
        }

        return $this->findById($id);
    }
}

// Singletons
$GLOBALS['bookingStorage'] = new MySqlBookingStorage();
$GLOBALS['eventTypeStorage'] = new EventTypeStorage();
$GLOBALS['serviceStorage'] = new ServiceStorage();
$GLOBALS['portfolioStorage'] = new PortfolioStorage();
$GLOBALS['testimonialStorage'] = new TestimonialStorage();
$GLOBALS['enquiryStorage'] = new EnquiryStorage();
