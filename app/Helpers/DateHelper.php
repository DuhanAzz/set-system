<?php

namespace App\Helpers;

require_once __DIR__ . '/RollTeamHelper.php';

class DateHelper {
    /**
     * Ambil tahun penyelenggaraan lomba dari tanggal mulai event dengan fallback aman.
     *
     * @param string|null $eventDate Tanggal mulai event (Y-m-d)
     * @return int Tahun penyelenggaraan event
     */
    public static function getEventYear($eventDate): int {
        if (!empty($eventDate) && $eventDate !== '0000-00-00') {
            $ts = strtotime((string)$eventDate);
            if ($ts !== false) {
                $year = (int)date('Y', $ts);
                if ($year >= 1900) {
                    return $year;
                }
            }
        }
        return (int)date('Y');
    }

    /**
     * Hitung umur berdasarkan patokan 31 Desember di tahun lomba diselenggarakan (Tahun Lomba - Tahun Lahir).
     *
     * @param string|null $dob Tanggal lahir (Y-m-d)
     * @param string|null $eventDate Tanggal pelaksanaan event (Y-m-d)
     * @return int Umur (dalam tahun)
     */
    public static function calculateAge($dob, $eventDate = null) {
        $eventYear = self::getEventYear($eventDate);

        // Patokan PORSEROSI: umur dihitung per 31 Desember di tahun lomba diselenggarakan
        try {
            if (empty($dob) || $dob === '0000-00-00') {
                return 0;
            }
            $cutoffDate = new \DateTime("$eventYear-12-31");
            $birthDate = new \DateTime($dob);
            if ($birthDate > $cutoffDate) {
                return 0;
            }

            return (int)$birthDate->diff($cutoffDate)->y;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Hitung umur efektif atlet untuk event (Veteran PON dipaksa masuk Senior = 25 tahun).
     */
    public static function getSkaterEventAge(array $skater, $eventDate): int {
        if (!empty($skater['is_pon_veteran'])) {
            return 25;
        }
        return self::calculateAge($skater['birth_date'] ?? null, $eventDate);
    }

    /**
     * Normalisasi label gender kelas lomba ke 'putra', 'putri', atau 'campuran'.
     */
    public static function normalizeClassGender(?string $classGender): string {
        $g = strtolower(trim((string)$classGender));
        if (in_array($g, ['putra', 'pa', 'm', 'male', 'l', 'laki-laki'], true)) {
            return 'putra';
        }
        if (in_array($g, ['putri', 'pi', 'f', 'female', 'p', 'perempuan'], true)) {
            return 'putri';
        }
        return 'campuran';
    }

    /**
     * Normalisasi gender atlet ke 'M', 'F', atau '' jika tidak diketahui.
     */
    public static function normalizeSkaterGender(?string $skaterGender): string {
        $g = strtolower(trim((string)$skaterGender));
        if (in_array($g, ['m', 'male', 'l', 'putra', 'pa', 'laki-laki'], true)) {
            return 'M';
        }
        if (in_array($g, ['f', 'female', 'p', 'putri', 'pi', 'perempuan'], true)) {
            return 'F';
        }
        return '';
    }

    /**
     * Evaluasi lengkap kelayakan atlet terhadap satu baris kelas (gender, KU, dan status veteran PON).
     * Dipakai bersama oleh validasi pendaftaran maupun audit entri Admin agar 100% konsisten.
     */
    public static function evaluateSkaterEntryEligibility(array $skater, array $cls, $eventDate, bool $allowTeamKuMix = false): array {
        $skaterGender = self::normalizeSkaterGender($skater['gender'] ?? null);
        $classGender = self::normalizeClassGender($cls['class_gender'] ?? ($cls['gender'] ?? null));
        $isEksebisi = strtoupper(trim((string)($cls['category_name'] ?? ''))) === 'EKSEBISI';
        $isTeamClass = !empty($cls['team_name']) || (!empty($cls['distance_name']) && RollTeamHelper::classifyDistance((string)$cls['distance_name']) !== null);

        $name = trim((string)($skater['skater_name'] ?? 'Atlet')) ?: 'Atlet';
        $messages = [];

        $genderMismatch = false;
        if ($classGender === 'putra' && $skaterGender !== 'M') {
            $genderMismatch = true;
            $messages[] = "$name (" . ($skaterGender === 'F' ? 'Putri' : 'Gender tidak valid') . ") tidak boleh didaftarkan di kelas Putra.";
        } elseif ($classGender === 'putri' && $skaterGender !== 'F') {
            $genderMismatch = true;
            $messages[] = "$name (" . ($skaterGender === 'M' ? 'Putra' : 'Gender tidak valid') . ") tidak boleh didaftarkan di kelas Putri.";
        }

        $age = self::getSkaterEventAge($skater, $eventDate);
        $minAge = (isset($cls['min_year']) && $cls['min_year'] !== '' && $cls['min_year'] !== null) ? (int)$cls['min_year'] : 0;
        $maxAge = (isset($cls['max_year']) && $cls['max_year'] !== '' && $cls['max_year'] !== null) ? (int)$cls['max_year'] : 99;

        $skipAgeCheck = $isEksebisi || ($allowTeamKuMix && $isTeamClass);
        $ageMismatch = false;
        if (!$skipAgeCheck && ($age < $minAge || $age > $maxAge)) {
            $ageMismatch = true;
            $eventYear = self::getEventYear($eventDate);
            $ku = trim((string)($cls['group_name'] ?? 'KU')) ?: 'KU';
            $messages[] = "$name (umur $age thn per 31 Des $eventYear) tidak masuk rentang $ku ($minAge-$maxAge thn).";
        }

        $kuLower = strtolower((string)($cls['group_name'] ?? ''));
        $ponMismatch = (!empty($skater['is_pon_veteran']) && !$isEksebisi && $kuLower !== '' && strpos($kuLower, 'senior') === false);

        return [
            'ok'              => !$genderMismatch && !$ageMismatch,
            'gender_mismatch' => $genderMismatch,
            'age_mismatch'    => $ageMismatch,
            'pon_mismatch'    => $ponMismatch,
            'age'             => $age,
            'skater_gender'   => $skaterGender,
            'class_gender'    => $classGender,
            'messages'        => $messages,
        ];
    }

    /**
     * Validasi kelayakan rentang umur atlet (patokan 31 Des tahun lomba) terhadap satu kelas lomba.
     * Mengembalikan pesan error jika tidak memenuhi syarat, atau null jika lolos/dikecualikan (Eksebisi atau Mix KU Tim).
     */
    public static function validateSkaterAgeForClass($db, array $skater, int $raceClassId, $eventDate, bool $allowTeamKuMix = false): ?string {
        $cls = self::fetchClassEligibilityRow($db, $raceClassId, false);
        if (!$cls || ($cls['category_name'] ?? '') === 'EKSEBISI') {
            return null;
        }
        $eval = self::evaluateSkaterEntryEligibility($skater, $cls, $eventDate, $allowTeamKuMix);
        if (!empty($eval['age_mismatch'])) {
            $age = $eval['age'];
            $eventYear = self::getEventYear($eventDate);
            $name = $skater['skater_name'] ?? 'Atlet';
            $ku = $cls['group_name'] ?? 'KU';
            $minAge = (int)($cls['min_year'] ?? 0);
            $maxAge = (int)($cls['max_year'] ?? 99);
            return "$name (umur $age thn per 31 Des $eventYear) tidak masuk rentang $ku ($minAge-$maxAge thn).";
        }
        return null;
    }

    /**
     * Validasi lengkap Gender + Kelompok Umur atlet terhadap satu kelas lomba dari DB.
     */
    public static function validateSkaterEligibilityForClass($db, array $skater, int $raceClassId, $eventDate, bool $allowTeamKuMix = false): ?string {
        $cls = self::fetchClassEligibilityRow($db, $raceClassId, true);
        if (!$cls) {
            return "Kelas lomba tidak valid.";
        }
        $eval = self::evaluateSkaterEntryEligibility($skater, $cls, $eventDate, $allowTeamKuMix);
        return $eval['ok'] ? null : implode(' ', $eval['messages']);
    }

    private static function fetchClassEligibilityRow($db, int $raceClassId, bool $includeGender = true): ?array {
        $cols = $includeGender
            ? "c.category_name, c.gender as class_gender, a.group_name, a.min_year, a.max_year"
            : "c.category_name, a.group_name, a.min_year, a.max_year";
        try {
            $stmt = $db->prepare("
                SELECT {$cols}, d.distance_name
                FROM roll_event_details c
                JOIN roll_ref_age_groups a ON c.age_group_id = a.id
                LEFT JOIN roll_ref_distances d ON c.distance_id = d.id
                WHERE c.id = ?
            ");
            $stmt->execute([$raceClassId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $e) {
            // Fallback jika skema uji minimal tidak memiliki roll_ref_distances / distance_id
            $stmt = $db->prepare("
                SELECT {$cols}
                FROM roll_event_details c
                JOIN roll_ref_age_groups a ON c.age_group_id = a.id
                WHERE c.id = ?
            ");
            $stmt->execute([$raceClassId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ?: null;
        }
    }

    /**
     * Ekstrak perkiraan tanggal lahir (Y-m-d) & gender ('M'|'F') dari NIK 16 digit Indonesia.
     */
    public static function parseNikBirthAndGender(?string $nik): ?array {
        $digits = preg_replace('/[^0-9]/', '', (string)$nik);
        if (strlen($digits) !== 16) {
            return null;
        }
        $ddRaw = (int)substr($digits, 6, 2);
        $mm = (int)substr($digits, 8, 2);
        $yy = (int)substr($digits, 10, 2);

        $expectedGender = ($ddRaw > 40) ? 'F' : 'M';
        $day = ($ddRaw > 40) ? ($ddRaw - 40) : $ddRaw;

        $curYy = (int)date('y');
        $fullYear = ($yy <= $curYy + 1) ? (2000 + $yy) : (1900 + $yy);
        if (!checkdate($mm, $day, $fullYear)) {
            return null;
        }

        return [
            'birth_date' => sprintf('%04d-%02d-%02d', $fullYear, $mm, $day),
            'gender'     => $expectedGender,
        ];
    }

    /**
     * Cek konsistensi NIK 16 digit terhadap input Tanggal Lahir dan Gender (peringatan dini).
     *
     * @return string[] Daftar pesan peringatan (kosong bila konsisten atau NIK bukan format tanggal valid)
     */
    public static function checkNikProfileConsistency(?string $nik, ?string $birthDate, ?string $gender): array {
        $parsed = self::parseNikBirthAndGender($nik);
        if ($parsed === null) {
            return [];
        }
        $warnings = [];
        $normGender = self::normalizeSkaterGender($gender);
        if ($normGender !== '' && $normGender !== $parsed['gender']) {
            $nikGenderLabel = $parsed['gender'] === 'F' ? 'Putri (F)' : 'Putra (M)';
            $inputGenderLabel = $normGender === 'F' ? 'Putri (F)' : 'Putra (M)';
            $warnings[] = "Gender ($inputGenderLabel) berbeda dengan kode NIK ($nikGenderLabel).";
        }
        $normDob = trim((string)$birthDate);
        if ($normDob !== '' && $normDob !== '0000-00-00' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $normDob)) {
            if ($normDob !== $parsed['birth_date']) {
                $warnings[] = "Tanggal lahir ($normDob) berbeda dengan tanggal pada NIK ({$parsed['birth_date']}).";
            }
        }
        return $warnings;
    }
}
