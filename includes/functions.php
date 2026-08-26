<?php
// Shared helpers: output escaping, case id generation, phone masking,
// address composition, status labels.

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function generate_case_id(string $prefix = 'MP', ?int $year = null): string
{
    $year = $year ?? (int) date('Y');
    // Excludes 0/O/1/I to avoid visual ambiguity when read aloud or handwritten.
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return sprintf('HX-%s-%d-%s', $prefix, $year, $code);
}

function mask_phone(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    $len = strlen($digits);
    if ($len < 4) {
        return str_repeat('X', $len);
    }
    $visibleStart = substr($digits, 0, 2);
    $visibleEnd = substr($digits, -2);
    $masked = str_repeat('X', max(0, $len - 4));
    return $visibleStart . $masked . $visibleEnd;
}

function identity_label(string $type): array
{
    $labels = [
        'tourist' => ['en' => 'Tourist', 'np' => 'पर्यटक'],
        'local_resident' => ['en' => 'Local Resident', 'np' => 'स्थानीय बासिन्दा'],
        'domestic_visitor' => ['en' => 'Domestic Visitor', 'np' => 'स्वदेशी भ्रमणकर्ता'],
        'other' => ['en' => 'Other', 'np' => 'अन्य'],
    ];
    return $labels[$type] ?? ['en' => ucfirst($type), 'np' => ''];
}

function status_label(string $status): array
{
    $labels = [
        'missing' => ['en' => 'Missing', 'np' => 'बेपत्ता'],
        'found' => ['en' => 'Found', 'np' => 'भेटियो'],
        'deceased' => ['en' => 'Deceased', 'np' => 'मृत्यु भएको'],
    ];
    return $labels[$status] ?? ['en' => ucfirst($status), 'np' => ''];
}

function compose_address_bilingual(PDO $pdo, ?int $provinceId, ?int $districtId, ?int $municipalityId, ?int $wardNo, ?string $detail): array
{
    $partsEn = [];
    $partsNp = [];

    if ($detail) {
        $partsEn[] = $detail;
        $partsNp[] = $detail;
    }

    if ($wardNo) {
        $partsEn[] = 'Ward ' . $wardNo;
        $partsNp[] = 'वडा ' . $wardNo;
    }

    if ($municipalityId) {
        $stmt = $pdo->prepare('SELECT name_en, name_np FROM municipalities WHERE id = ?');
        $stmt->execute([$municipalityId]);
        if ($row = $stmt->fetch()) {
            $partsEn[] = $row['name_en'];
            $partsNp[] = $row['name_np'];
        }
    }

    if ($districtId) {
        $stmt = $pdo->prepare('SELECT name_en, name_np FROM districts WHERE id = ?');
        $stmt->execute([$districtId]);
        if ($row = $stmt->fetch()) {
            $partsEn[] = $row['name_en'];
            $partsNp[] = $row['name_np'];
        }
    }

    if ($provinceId) {
        $stmt = $pdo->prepare('SELECT name_en, name_np FROM provinces WHERE id = ?');
        $stmt->execute([$provinceId]);
        if ($row = $stmt->fetch()) {
            $partsEn[] = $row['name_en'];
            $partsNp[] = $row['name_np'];
        }
    }

    return [
        'en' => implode(', ', $partsEn),
        'np' => implode(', ', $partsNp),
    ];
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}
