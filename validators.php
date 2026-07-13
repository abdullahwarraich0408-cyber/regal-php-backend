<?php

class Validators {
    public static function slugify(string $value): string {
        $value = trim($value);
        $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
        $value = preg_replace('/^-+|-+$/', '', $value);
        return strtolower($value);
    }

    private static function validateEmail(string $email): bool {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    // Helper to run partial or full validation
    private static function checkField(array $input, string $field, bool $isPartial, callable $validator, $default = null) {
        if (!array_key_exists($field, $input)) {
            return $isPartial ? [null, null] : [$default, null];
        }
        return $validator($input[$field]);
    }

    // --- Booking Validation ---
    public static function validateBooking(array $input): array {
        $errors = [];
        $data = [];

        $venueTypes = ["Indoor", "Outdoor", "Both"];
        $contactMethods = ["Email", "Phone", "WhatsApp"];
        $decorServices = [
            "Backdrop", "Balloon decor", "Table styling", "Floral arrangements",
            "Full event styling", "Entrance styling", "Stage or focal-point decor"
        ];
        $budgetRanges = [
            "Under £500", "£500 – £1,500", "£1,500 – £3,000", "£3,000 – £6,000", "£6,000+", "Not sure yet"
        ];

        // eventType: string, min 1, max 80
        $eventType = isset($input['eventType']) ? trim((string)$input['eventType']) : '';
        if ($eventType === '') {
            $errors['eventType'][] = "Please select an event type";
        } elseif (mb_strlen($eventType) > 80) {
            $errors['eventType'][] = "Event type must be 80 characters or fewer";
        } else {
            $data['eventType'] = $eventType;
        }

        // preferredDate: string, min 1
        $preferredDate = isset($input['preferredDate']) ? trim((string)$input['preferredDate']) : '';
        if ($preferredDate === '') {
            $errors['preferredDate'][] = "Please choose a preferred date";
        } else {
            $data['preferredDate'] = $preferredDate;
        }

        // alternativeDate: string optional
        $data['alternativeDate'] = isset($input['alternativeDate']) ? trim((string)$input['alternativeDate']) : '';

        // eventLocation: string, min 2, max 160
        $eventLocation = isset($input['eventLocation']) ? trim((string)$input['eventLocation']) : '';
        if (mb_strlen($eventLocation) < 2) {
            $errors['eventLocation'][] = "Please share the venue or location";
        } elseif (mb_strlen($eventLocation) > 160) {
            $errors['eventLocation'][] = "Location must be 160 characters or fewer";
        } else {
            $data['eventLocation'] = $eventLocation;
        }

        // area: string optional
        $area = isset($input['area']) ? trim((string)$input['area']) : '';
        if (mb_strlen($area) > 120) {
            $errors['area'][] = "Area must be 120 characters or fewer";
        } else {
            $data['area'] = $area;
        }

        // guestCount: string optional
        $guestCount = isset($input['guestCount']) ? trim((string)$input['guestCount']) : '';
        if (mb_strlen($guestCount) > 20) {
            $errors['guestCount'][] = "Guest count must be 20 characters or fewer";
        } else {
            $data['guestCount'] = $guestCount;
        }

        // venueType: enum optional
        if (isset($input['venueType']) && $input['venueType'] !== null) {
            $vt = (string)$input['venueType'];
            if (!in_array($vt, $venueTypes)) {
                $errors['venueType'][] = "Invalid venue type";
            } else {
                $data['venueType'] = $vt;
            }
        } else {
            $data['venueType'] = null;
        }

        // setupTime: string optional
        $setupTime = isset($input['setupTime']) ? trim((string)$input['setupTime']) : '';
        if (mb_strlen($setupTime) > 120) {
            $errors['setupTime'][] = "Setup time must be 120 characters or fewer";
        } else {
            $data['setupTime'] = $setupTime;
        }

        // theme: string optional
        $theme = isset($input['theme']) ? trim((string)$input['theme']) : '';
        if (mb_strlen($theme) > 200) {
            $errors['theme'][] = "Theme must be 200 characters or fewer";
        } else {
            $data['theme'] = $theme;
        }

        // servicesNeeded: array
        $servicesNeeded = $input['servicesNeeded'] ?? [];
        if (!is_array($servicesNeeded)) {
            $servicesNeeded = [];
        }
        foreach ($servicesNeeded as $srv) {
            if (!in_array($srv, $decorServices)) {
                $errors['servicesNeeded'][] = "Invalid service selected: " . $srv;
                break;
            }
        }
        $data['servicesNeeded'] = $servicesNeeded;

        // budgetRange: enum optional
        if (isset($input['budgetRange']) && $input['budgetRange'] !== null) {
            $br = (string)$input['budgetRange'];
            if (!in_array($br, $budgetRanges)) {
                $errors['budgetRange'][] = "Invalid budget range";
            } else {
                $data['budgetRange'] = $br;
            }
        } else {
            $data['budgetRange'] = null;
        }

        // inspirationNotes: string optional
        $inspirationNotes = isset($input['inspirationNotes']) ? trim((string)$input['inspirationNotes']) : '';
        if (mb_strlen($inspirationNotes) > 1500) {
            $errors['inspirationNotes'][] = "Notes must be 1500 characters or fewer";
        } else {
            $data['inspirationNotes'] = $inspirationNotes;
        }

        // fullName: string, min 2, max 120
        $fullName = isset($input['fullName']) ? trim((string)$input['fullName']) : '';
        if (mb_strlen($fullName) < 2) {
            $errors['fullName'][] = "Please share your full name";
        } elseif (mb_strlen($fullName) > 120) {
            $errors['fullName'][] = "Full name must be 120 characters or fewer";
        } else {
            $data['fullName'] = $fullName;
        }

        // email: valid email optional or empty
        $email = isset($input['email']) ? trim((string)$input['email']) : '';
        if ($email !== '') {
            if (!self::validateEmail($email)) {
                $errors['email'][] = "Please enter a valid email";
            } elseif (mb_strlen($email) > 200) {
                $errors['email'][] = "Email must be 200 characters or fewer";
            } else {
                $data['email'] = $email;
            }
        } else {
            $data['email'] = '';
        }

        // phone: string optional
        $phone = isset($input['phone']) ? trim((string)$input['phone']) : '';
        if (mb_strlen($phone) > 40) {
            $errors['phone'][] = "Phone must be 40 characters or fewer";
        } else {
            $data['phone'] = $phone;
        }

        // preferredContactMethod: enum
        $pcm = isset($input['preferredContactMethod']) ? (string)$input['preferredContactMethod'] : '';
        if (!in_array($pcm, $contactMethods)) {
            $errors['preferredContactMethod'][] = "Choose a preferred contact method";
        } else {
            $data['preferredContactMethod'] = $pcm;
        }

        // message: string optional
        $message = isset($input['message']) ? trim((string)$input['message']) : '';
        if (mb_strlen($message) > 1500) {
            $errors['message'][] = "Message must be 1500 characters or fewer";
        } else {
            $data['message'] = $message;
        }

        // consent: must be a real boolean true (reject string "false" coercion)
        if (!array_key_exists('consent', $input) || !is_bool($input['consent'])) {
            $errors['consent'][] = "Please confirm consent to proceed";
        } elseif ($input['consent'] !== true) {
            $errors['consent'][] = "Please confirm consent to proceed";
        } else {
            $data['consent'] = true;
        }

        // refinement: email or phone must be provided
        if (empty($data['email']) && empty($data['phone'])) {
            $errors['email'][] = "Please provide either an email or a phone number";
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }

    // --- Enquiry Validation ---
    public static function validateEnquiry(array $input): array {
        $errors = [];
        $data = [];

        $fullName = isset($input['fullName']) ? trim((string)$input['fullName']) : '';
        if (mb_strlen($fullName) < 2) {
            $errors['fullName'][] = "Full name must be at least 2 characters";
        } elseif (mb_strlen($fullName) > 120) {
            $errors['fullName'][] = "Full name must be 120 characters or fewer";
        } else {
            $data['fullName'] = $fullName;
        }

        $phone = isset($input['phone']) ? trim((string)$input['phone']) : '';
        if (mb_strlen($phone) < 6) {
            $errors['phone'][] = "Phone number must be at least 6 characters";
        } elseif (mb_strlen($phone) > 40) {
            $errors['phone'][] = "Phone number must be 40 characters or fewer";
        } else {
            $data['phone'] = $phone;
        }

        $eventType = isset($input['eventType']) ? trim((string)$input['eventType']) : '';
        if ($eventType === '') {
            $errors['eventType'][] = "Event type is required";
        } elseif (mb_strlen($eventType) > 80) {
            $errors['eventType'][] = "Event type must be 80 characters or fewer";
        } else {
            $data['eventType'] = $eventType;
        }

        $eventDate = isset($input['eventDate']) ? trim((string)$input['eventDate']) : '';
        if ($eventDate === '') {
            $errors['eventDate'][] = "Event date is required";
        } elseif (mb_strlen($eventDate) > 32) {
            $errors['eventDate'][] = "Event date must be 32 characters or fewer";
        } else {
            $data['eventDate'] = $eventDate;
        }

        $source = isset($input['source']) ? trim((string)$input['source']) : 'website';
        if ($source === '') {
            $source = 'website';
        }
        if (mb_strlen($source) > 40) {
            $errors['source'][] = "Source must be 40 characters or fewer";
        } else {
            $data['source'] = $source;
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }

    // --- Event Type Validation ---
    public static function validateEventType(array $input, bool $isPartial = false): array {
        $errors = [];
        $data = [];

        $icons = ["heart", "cake", "baby", "party-popper", "briefcase", "wand-2", "sparkles", "calendar", "star", "flower-2"];

        // name
        if (!$isPartial || array_key_exists('name', $input)) {
            $name = isset($input['name']) ? trim((string)$input['name']) : '';
            if (mb_strlen($name) < 2) {
                $errors['name'][] = "Name must be at least 2 characters";
            } elseif (mb_strlen($name) > 80) {
                $errors['name'][] = "Name must be 80 characters or fewer";
            } else {
                $data['name'] = $name;
            }
        }

        // icon
        if (!$isPartial || array_key_exists('icon', $input)) {
            $icon = isset($input['icon']) ? (string)$input['icon'] : 'sparkles';
            if (!in_array($icon, $icons)) {
                $errors['icon'][] = "Invalid icon selected";
            } else {
                $data['icon'] = $icon;
            }
        }

        // published
        if (!$isPartial || array_key_exists('published', $input)) {
            $data['published'] = isset($input['published']) ? (bool)$input['published'] : true;
        }

        // sortOrder
        if (!$isPartial || array_key_exists('sortOrder', $input)) {
            $sortOrder = isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0;
            if ($sortOrder < 0) {
                $errors['sortOrder'][] = "Sort order must be a non-negative number";
            } else {
                $data['sortOrder'] = $sortOrder;
            }
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }

    // --- Service Validation ---
    public static function validateService(array $input, bool $isPartial = false): array {
        $errors = [];
        $data = [];

        $icons = ["heart", "cake", "baby", "party-popper", "briefcase", "wand-2", "sparkles", "calendar", "star", "flower-2", "frame", "utensils"];

        // slug
        if (array_key_exists('slug', $input) && $input['slug'] !== null) {
            $slug = trim((string)$input['slug']);
            if ($slug !== '') {
                if (mb_strlen($slug) < 2 || mb_strlen($slug) > 80) {
                    $errors['slug'][] = "Slug must be between 2 and 80 characters";
                } else {
                    $data['slug'] = $slug;
                }
            }
        }

        // title
        if (!$isPartial || array_key_exists('title', $input)) {
            $title = isset($input['title']) ? trim((string)$input['title']) : '';
            if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
                $errors['title'][] = "Title must be between 2 and 120 characters";
            } else {
                $data['title'] = $title;
            }
        }

        // icon
        if (!$isPartial || array_key_exists('icon', $input)) {
            $icon = isset($input['icon']) ? (string)$input['icon'] : 'sparkles';
            if (!in_array($icon, $icons)) {
                $errors['icon'][] = "Invalid icon selected";
            } else {
                $data['icon'] = $icon;
            }
        }

        // bestFor
        if (!$isPartial || array_key_exists('bestFor', $input)) {
            $bestFor = isset($input['bestFor']) ? trim((string)$input['bestFor']) : '';
            if (mb_strlen($bestFor) < 2 || mb_strlen($bestFor) > 120) {
                $errors['bestFor'][] = "Best for must be between 2 and 120 characters";
            } else {
                $data['bestFor'] = $bestFor;
            }
        }

        // shortDescription
        if (!$isPartial || array_key_exists('shortDescription', $input)) {
            $short = isset($input['shortDescription']) ? trim((string)$input['shortDescription']) : '';
            if (mb_strlen($short) < 10 || mb_strlen($short) > 300) {
                $errors['shortDescription'][] = "Short description must be between 10 and 300 characters";
            } else {
                $data['shortDescription'] = $short;
            }
        }

        // longDescription
        if (!$isPartial || array_key_exists('longDescription', $input)) {
            $long = isset($input['longDescription']) ? trim((string)$input['longDescription']) : '';
            if (mb_strlen($long) < 20 || mb_strlen($long) > 2000) {
                $errors['longDescription'][] = "Long description must be between 20 and 2000 characters";
            } else {
                $data['longDescription'] = $long;
            }
        }

        // highlights
        if (!$isPartial || array_key_exists('highlights', $input)) {
            $highlights = $input['highlights'] ?? [];
            if (!is_array($highlights)) {
                $highlights = [];
            }
            foreach ($highlights as $hl) {
                $hlTrim = trim((string)$hl);
                if (mb_strlen($hlTrim) < 2 || mb_strlen($hlTrim) > 120) {
                    $errors['highlights'][] = "Each highlight must be between 2 and 120 characters";
                    break;
                }
            }
            $data['highlights'] = $highlights;
        }

        // published
        if (!$isPartial || array_key_exists('published', $input)) {
            $data['published'] = isset($input['published']) ? (bool)$input['published'] : true;
        }

        // sortOrder
        if (!$isPartial || array_key_exists('sortOrder', $input)) {
            $sortOrder = isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0;
            if ($sortOrder < 0) {
                $errors['sortOrder'][] = "Sort order must be non-negative";
            } else {
                $data['sortOrder'] = $sortOrder;
            }
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }

    // --- Portfolio Validation ---
    public static function validatePortfolio(array $input, bool $isPartial = false): array {
        $errors = [];
        $data = [];

        $categories = ["Weddings", "Private Events", "Corporate"];

        // slug
        if (array_key_exists('slug', $input) && $input['slug'] !== null) {
            $slug = trim((string)$input['slug']);
            if ($slug !== '') {
                if (mb_strlen($slug) > 120) {
                    $errors['slug'][] = "Slug must be 120 characters or fewer";
                } else {
                    $data['slug'] = $slug;
                }
            }
        }

        // title
        if (!$isPartial || array_key_exists('title', $input)) {
            $title = isset($input['title']) ? trim((string)$input['title']) : '';
            if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
                $errors['title'][] = "Title must be between 2 and 160 characters";
            } else {
                $data['title'] = $title;
            }
        }

        // category
        if (!$isPartial || array_key_exists('category', $input)) {
            $category = isset($input['category']) ? (string)$input['category'] : '';
            if (!in_array($category, $categories)) {
                $errors['category'][] = "Invalid category selected";
            } else {
                $data['category'] = $category;
            }
        }

        // imageUrl
        if (!$isPartial || array_key_exists('imageUrl', $input)) {
            $data['imageUrl'] = isset($input['imageUrl']) ? trim((string)$input['imageUrl']) : '';
        }

        // gallery
        if (!$isPartial || array_key_exists('gallery', $input)) {
            $gallery = $input['gallery'] ?? [];
            if (!is_array($gallery)) {
                $gallery = [];
            }
            $data['gallery'] = array_map('strval', $gallery);
        }

        // clientName
        if (!$isPartial || array_key_exists('clientName', $input)) {
            $clientName = isset($input['clientName']) ? trim((string)$input['clientName']) : '';
            if (mb_strlen($clientName) > 120) {
                $errors['clientName'][] = "Client name must be 120 characters or fewer";
            } else {
                $data['clientName'] = $clientName;
            }
        }

        // description
        if (!$isPartial || array_key_exists('description', $input)) {
            $description = isset($input['description']) ? trim((string)$input['description']) : '';
            if (mb_strlen($description) > 5000) {
                $errors['description'][] = "Description must be 5000 characters or fewer";
            } else {
                $data['description'] = $description;
            }
        }

        // highlights
        if (!$isPartial || array_key_exists('highlights', $input)) {
            $highlights = $input['highlights'] ?? [];
            if (!is_array($highlights)) {
                $highlights = [];
            }
            $data['highlights'] = array_map('strval', $highlights);
        }

        // instagramUrl
        if (!$isPartial || array_key_exists('instagramUrl', $input)) {
            $data['instagramUrl'] = isset($input['instagramUrl']) ? trim((string)$input['instagramUrl']) : '';
        }

        // palette: tuple of 2 strings
        if (!$isPartial || array_key_exists('palette', $input)) {
            $palette = $input['palette'] ?? null;
            if ($palette === null) {
                $data['palette'] = ["oklch(0.95 0.03 85)", "oklch(0.82 0.08 70)"];
            } else {
                if (!is_array($palette) || count($palette) !== 2) {
                    $errors['palette'][] = "Palette must contain exactly 2 color strings";
                } else {
                    $data['palette'] = [ (string)$palette[0], (string)$palette[1] ];
                }
            }
        }

        // published
        if (!$isPartial || array_key_exists('published', $input)) {
            $data['published'] = isset($input['published']) ? (bool)$input['published'] : true;
        }

        // sortOrder
        if (!$isPartial || array_key_exists('sortOrder', $input)) {
            $sortOrder = isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0;
            if ($sortOrder < 0) {
                $errors['sortOrder'][] = "Sort order must be non-negative";
            } else {
                $data['sortOrder'] = $sortOrder;
            }
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }

    // --- Testimonial Validation ---
    public static function validateTestimonial(array $input, bool $isPartial = false): array {
        $errors = [];
        $data = [];

        // quote
        if (!$isPartial || array_key_exists('quote', $input)) {
            $quote = isset($input['quote']) ? trim((string)$input['quote']) : '';
            if (mb_strlen($quote) < 10 || mb_strlen($quote) > 2000) {
                $errors['quote'][] = "Quote must be between 10 and 2000 characters";
            } else {
                $data['quote'] = $quote;
            }
        }

        // name
        if (!$isPartial || array_key_exists('name', $input)) {
            $name = isset($input['name']) ? trim((string)$input['name']) : '';
            if ($name === '') {
                $errors['name'][] = "Name is required";
            } elseif (mb_strlen($name) > 120) {
                $errors['name'][] = "Name must be 120 characters or fewer";
            } else {
                $data['name'] = $name;
            }
        }

        // event
        if (!$isPartial || array_key_exists('event', $input)) {
            $event = isset($input['event']) ? trim((string)$input['event']) : '';
            if ($event === '') {
                $errors['event'][] = "Event description is required";
            } elseif (mb_strlen($event) > 120) {
                $errors['event'][] = "Event description must be 120 characters or fewer";
            } else {
                $data['event'] = $event;
            }
        }

        // rating
        if (!$isPartial || array_key_exists('rating', $input)) {
            $rating = isset($input['rating']) ? (int)$input['rating'] : 5;
            if ($rating < 1 || $rating > 5) {
                $errors['rating'][] = "Rating must be an integer between 1 and 5";
            } else {
                $data['rating'] = $rating;
            }
        }

        // source
        if (!$isPartial || array_key_exists('source', $input)) {
            $source = isset($input['source']) ? (string)$input['source'] : 'client';
            if (!in_array($source, ['client', 'google'])) {
                $errors['source'][] = "Source must be 'client' or 'google'";
            } else {
                $data['source'] = $source;
            }
        }

        // published
        if (!$isPartial || array_key_exists('published', $input)) {
            $data['published'] = isset($input['published']) ? (bool)$input['published'] : true;
        }

        // sortOrder
        if (!$isPartial || array_key_exists('sortOrder', $input)) {
            $sortOrder = isset($input['sortOrder']) ? (int)$input['sortOrder'] : 0;
            if ($sortOrder < 0) {
                $errors['sortOrder'][] = "Sort order must be non-negative";
            } else {
                $data['sortOrder'] = $sortOrder;
            }
        }

        if (count($errors) > 0) {
            return ['success' => false, 'fieldErrors' => $errors];
        }

        return ['success' => true, 'data' => $data];
    }
}
