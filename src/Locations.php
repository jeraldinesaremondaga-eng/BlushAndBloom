<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Locations
{
    private PDO $pdo;

    public function __construct(string $sqlitePath)
    {
        $this->pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /** @return list<array{iso: string, name: string, flag: string, phonecode: string, max_phone_digits: int, trunk_prefix: string, has_postcode: bool}> */
    public function allCountries(): array
    {
        $rows = $this->pdo
            ->query('SELECT iso, name, flag, phonecode, max_phone_digits, trunk_prefix, postcode_regex FROM countries ORDER BY name ASC')
            ->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'iso' => (string) $row['iso'],
                'name' => (string) $row['name'],
                'flag' => (string) $row['flag'],
                'phonecode' => (string) $row['phonecode'],
                'max_phone_digits' => (int) ($row['max_phone_digits'] ?? 15),
                'trunk_prefix' => (string) ($row['trunk_prefix'] ?? ''),
                'has_postcode' => $row['postcode_regex'] !== null && $row['postcode_regex'] !== '',
            ];
        }
        return $out;
    }

    /** @return ?array{iso: string, name: string, flag: string, phonecode: string, postcode_regex: ?string, postcode_flags: ?string} */
    public function findCountry(string $input): ?array
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT iso, name, flag, phonecode, postcode_regex, postcode_flags
             FROM countries
             WHERE UPPER(iso) = UPPER(:iso) OR name_lower = :lower
             LIMIT 1'
        );
        $stmt->execute([
            'iso' => $trimmed,
            'lower' => mb_strtolower($trimmed, 'UTF-8'),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<string> */
    public function searchCities(string $countryIso, string $query = '', int $limit = 60): array
    {
        $iso = strtoupper(trim($countryIso));
        $limit = max(1, min($limit, 100));
        $q = mb_strtolower(trim($query), 'UTF-8');

        if ($q === '') {
            $stmt = $this->pdo->prepare(
                'SELECT name FROM cities WHERE country_iso = :iso ORDER BY name ASC LIMIT :lim'
            );
            $stmt->bindValue(':iso', $iso);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return array_column($stmt->fetchAll(), 'name');
        }

        // Prefix matches first, then substring matches
        $stmt = $this->pdo->prepare(
            'SELECT name FROM cities
             WHERE country_iso = :iso AND name_lower LIKE :contains
             ORDER BY CASE WHEN name_lower LIKE :prefix THEN 0 ELSE 1 END, LENGTH(name) ASC, name ASC
             LIMIT :lim'
        );
        $stmt->bindValue(':iso', $iso);
        $stmt->bindValue(':prefix', $q . '%');
        $stmt->bindValue(':contains', '%' . $q . '%');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'name');
    }

    public function canonicalCity(string $countryIso, string $cityName): ?string
    {
        $trimmed = trim($cityName);
        if ($trimmed === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT name FROM cities
             WHERE country_iso = :iso AND name_lower = :lower
             LIMIT 1'
        );
        $stmt->execute([
            'iso' => strtoupper(trim($countryIso)),
            'lower' => mb_strtolower($trimmed, 'UTF-8'),
        ]);
        $row = $stmt->fetch();
        return $row ? (string) $row['name'] : null;
    }

    public function validatePostcode(array $countryRow, string $postcode): bool
    {
        $trimmed = trim($postcode);
        $regex = $countryRow['postcode_regex'] ?? null;
        if ($regex === null || $regex === '') {
            // Country has no postal code requirement in dataset; allow blank or sensible code
            return $trimmed === '' || preg_match('/^[A-Za-z0-9\s-]{2,16}$/', $trimmed) === 1;
        }
        if ($trimmed === '') {
            return false;
        }
        $flags = preg_replace('/[^imsuxADU]/', '', (string) ($countryRow['postcode_flags'] ?? ''));
        // Most European/international postal codes should also accept lowercase input cleanly
        if (!str_contains($flags, 'i')) {
            $flags .= 'i';
        }
        $pattern = '/' . str_replace('/', '\/', (string) $regex) . '/' . $flags;
        return @preg_match($pattern, $trimmed) === 1;
    }
}
