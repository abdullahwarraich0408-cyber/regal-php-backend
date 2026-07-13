<?php

class Mappers {
    public static function parseJsonArray($value): array {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            try {
                $parsed = json_decode($value, true);
                return is_array($parsed) ? $parsed : [];
            } catch (Exception $e) {
                return [];
            }
        }
        return [];
    }

    public static function formatIsoDate($dateStr): string {
        if (!$dateStr) {
            return '';
        }
        try {
            // MySQL TIMESTAMP is stored/returned in the connection session timezone;
            // treat naive values as UTC to match Node's Date#toISOString() output.
            if ($dateStr instanceof DateTimeInterface) {
                $dt = DateTimeImmutable::createFromInterface($dateStr)->setTimezone(new DateTimeZone('UTC'));
            } else {
                $raw = (string)$dateStr;
                $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', $raw, new DateTimeZone('UTC'));
                if ($dt === false) {
                    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $raw, new DateTimeZone('UTC'));
                }
                if ($dt === false) {
                    $dt = new DateTimeImmutable($raw, new DateTimeZone('UTC'));
                }
            }
            $ms = (int)floor(((int)$dt->format('u')) / 1000);
            return $dt->format('Y-m-d\TH:i:s') . '.' . sprintf('%03d', $ms) . 'Z';
        } catch (Exception $e) {
            return (string)$dateStr;
        }
    }

    // Booking Mapper
    public static function rowToBooking(array $row): array {
        return [
            'id' => $row['id'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'status' => $row['status'],
            'eventType' => $row['event_type'],
            'preferredDate' => $row['preferred_date'],
            'alternativeDate' => $row['alternative_date'] ?? '',
            'eventLocation' => $row['event_location'],
            'area' => $row['area'] ?? '',
            'guestCount' => $row['guest_count'] ?? '',
            'venueType' => $row['venue_type'] ?? null,
            'setupTime' => $row['setup_time'] ?? '',
            'theme' => $row['theme'] ?? '',
            'servicesNeeded' => self::parseJsonArray($row['services_needed']),
            'budgetRange' => $row['budget_range'] ?? null,
            'inspirationNotes' => $row['inspiration_notes'] ?? '',
            'fullName' => $row['full_name'],
            'email' => $row['email'] ?? '',
            'phone' => $row['phone'] ?? '',
            'preferredContactMethod' => $row['preferred_contact_method'],
            'message' => $row['message'] ?? '',
            'consent' => (bool)$row['consent']
        ];
    }

    public static function bookingInputToColumns(array $input): array {
        return [
            'event_type' => $input['eventType'],
            'preferred_date' => $input['preferredDate'],
            'alternative_date' => $input['alternativeDate'] ?? '',
            'event_location' => $input['eventLocation'],
            'area' => $input['area'] ?? '',
            'guest_count' => $input['guestCount'] ?? '',
            'venue_type' => $input['venueType'] ?? null,
            'setup_time' => $input['setupTime'] ?? '',
            'theme' => $input['theme'] ?? '',
            'services_needed' => json_encode($input['servicesNeeded'] ?? []),
            'budget_range' => $input['budgetRange'] ?? null,
            'inspiration_notes' => $input['inspirationNotes'] ?? '',
            'full_name' => $input['fullName'],
            'email' => $input['email'] ?? '',
            'phone' => $input['phone'] ?? '',
            'preferred_contact_method' => $input['preferredContactMethod'],
            'message' => $input['message'] ?? '',
            'consent' => !empty($input['consent']) ? 1 : 0
        ];
    }

    // Event Type Mapper
    public static function rowToEventType(array $row): array {
        return [
            'id' => $row['id'],
            'name' => $row['name'],
            'icon' => $row['icon'],
            'published' => (bool)$row['published'],
            'sortOrder' => (int)$row['sort_order'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'updatedAt' => self::formatIsoDate($row['updated_at'])
        ];
    }

    public static function eventTypeInputToColumns(array $input): array {
        return [
            'name' => $input['name'],
            'icon' => $input['icon'] ?? 'sparkles',
            'published' => !empty($input['published']) ? 1 : 0,
            'sort_order' => isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0
        ];
    }

    // Service Mapper
    public static function rowToService(array $row): array {
        return [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'title' => $row['title'],
            'icon' => $row['icon'],
            'bestFor' => $row['best_for'],
            'short' => $row['short_description'],
            'long' => $row['long_description'],
            'highlights' => self::parseJsonArray($row['highlights']),
            'published' => (bool)$row['published'],
            'sortOrder' => (int)$row['sort_order'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'updatedAt' => self::formatIsoDate($row['updated_at'])
        ];
    }

    public static function serviceInputToColumns(array $input): array {
        return [
            'slug' => $input['slug'] ?? '',
            'title' => $input['title'],
            'icon' => $input['icon'] ?? 'sparkles',
            'best_for' => $input['bestFor'],
            'short_description' => $input['shortDescription'],
            'long_description' => $input['longDescription'],
            'highlights' => json_encode($input['highlights'] ?? []),
            'published' => !empty($input['published']) ? 1 : 0,
            'sort_order' => isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0
        ];
    }

    // Portfolio Mapper
    public static function rowToPortfolio(array $row): array {
        $palette = self::parseJsonArray($row['palette']);
        if (count($palette) < 2) {
            $palette = ["oklch(0.95 0.03 85)", "oklch(0.82 0.08 70)"];
        }

        return [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'title' => $row['title'],
            'category' => $row['category'],
            'imageUrl' => $row['cover_image_url'] ?? '',
            'gallery' => self::parseJsonArray($row['gallery']),
            'clientName' => $row['client_name'] ?? '',
            'description' => $row['description'] ?? '',
            'highlights' => self::parseJsonArray($row['highlights']),
            'instagramUrl' => $row['instagram_url'] ?? '',
            'palette' => $palette,
            'published' => (bool)$row['published'],
            'sortOrder' => (int)$row['sort_order'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'updatedAt' => self::formatIsoDate($row['updated_at'])
        ];
    }

    public static function portfolioInputToColumns(array $input): array {
        $palette = $input['palette'] ?? ["oklch(0.95 0.03 85)", "oklch(0.82 0.08 70)"];
        return [
            'slug' => $input['slug'] ?? '',
            'title' => $input['title'],
            'category' => $input['category'],
            'cover_image_url' => $input['imageUrl'] ?? '',
            'gallery' => json_encode($input['gallery'] ?? []),
            'client_name' => $input['clientName'] ?? '',
            'description' => $input['description'] ?? '',
            'highlights' => json_encode($input['highlights'] ?? []),
            'instagram_url' => $input['instagramUrl'] ?? '',
            'palette' => json_encode($palette),
            'published' => !empty($input['published']) ? 1 : 0,
            'sort_order' => isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0
        ];
    }

    // Testimonial Mapper
    public static function rowToTestimonial(array $row): array {
        return [
            'id' => $row['id'],
            'quote' => $row['quote'],
            'name' => $row['name'],
            'event' => $row['event'],
            'rating' => (int)$row['rating'],
            'source' => $row['source'] ?? 'client',
            'published' => (bool)$row['published'],
            'sortOrder' => (int)$row['sort_order'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'updatedAt' => self::formatIsoDate($row['updated_at'])
        ];
    }

    public static function testimonialInputToColumns(array $input): array {
        return [
            'quote' => $input['quote'],
            'name' => $input['name'],
            'event' => $input['event'],
            'rating' => isset($input['rating']) ? (int)$input['rating'] : 5,
            'source' => $input['source'] ?? 'client',
            'published' => !empty($input['published']) ? 1 : 0,
            'sort_order' => isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0
        ];
    }

    // Enquiry Mapper
    public static function rowToEnquiry(array $row): array {
        return [
            'id' => $row['id'],
            'fullName' => $row['full_name'],
            'phone' => $row['phone'],
            'eventType' => $row['event_type'],
            'eventDate' => $row['event_date'],
            'source' => $row['source'] ?? 'website',
            'status' => $row['status'],
            'createdAt' => self::formatIsoDate($row['created_at']),
            'updatedAt' => self::formatIsoDate($row['updated_at'])
        ];
    }
}
