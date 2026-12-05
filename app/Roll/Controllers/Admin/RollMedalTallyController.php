<?php

namespace App\Roll\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use PDO;

class RollMedalTallyController extends Controller {

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . getenv('APP_URL') . "/roll/login");
            exit;
        }
    }

    private function buildMedalTallyPayload($db, int $eventId): array {
        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $eventInfo = $stmtEvt->fetch(PDO::FETCH_ASSOC) ?: [];

        $partType = $eventInfo['participation_type'] ?? 'club';
        $defaultGroup = match($partType) {
            'school' => 'school',
            'contingent_province' => 'province',
            'contingent_city' => 'city',
            default => 'club'
        };

        $groupBy = $_GET['group_by'] ?? $defaultGroup;
        $labelTitle = match($groupBy) {
            'school' => 'NAMA SEKOLAH',
            'province' => 'KONTINGEN PROVINSI',
            'city' => 'KONTINGEN KOTA / KABUPATEN',
            default => 'NAMA KLUB / TIM'
        };

        $savedRules = \App\Helpers\RollMedalHelper::getThbRules($db, $eventId);
        list($effectiveRules, $previewMode) = $this->resolveEffectiveRulesForPreview($savedRules, (string)($_GET['preview_mode'] ?? ''));

        $reviewBundle = \App\Helpers\RollMedalHelper::calculateStandingsWithReview($db, $eventId, [
            'groupBy'  => $groupBy,
            'thbRules' => $effectiveRules,
        ]);

        return [
            'eventInfo'    => $eventInfo,
            'partType'     => $partType,
            'groupBy'      => $groupBy,
            'labelTitle'   => $labelTitle,
            'savedRules'   => $savedRules,
            'previewMode'  => $previewMode,
            'reviewBundle' => $reviewBundle,
        ];
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $payload = $this->buildMedalTallyPayload($db, (int)$eventId);
        $calc = $payload['reviewBundle']['active'];

        return $this->view('roll/admin/medal_tally/index', [
            'standings'     => $calc['standings'],
            'champions'     => $calc['champions'],
            'classAudit'    => $calc['class_audit'],
            'classReview'   => $calc['class_review'] ?? [],
            'mixExclusions' => $calc['mix_exclusions'],
            'thbRules'      => $calc['thb_rules'] ?? $payload['savedRules'],
            'savedThbRules' => $payload['savedRules'],
            'previewMode'   => $payload['previewMode'],
            'modeReview'    => $payload['reviewBundle'],
            'medalTally'    => $calc['standings']['Speed'] ?? [],
            'eventInfo'     => $payload['eventInfo'],
            'labelTitle'    => $payload['labelTitle'],
            'groupBy'       => $payload['groupBy'],
            'partType'      => $payload['partType'],
            'eventId'       => $eventId
        ]);
    }

    public function export_medal_tally_xls() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) {
            die("Event not selected.");
        }

        $payload = $this->buildMedalTallyPayload($db, $eventId);
        $safeEvent = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)($payload['eventInfo']['event_name'] ?? ('Event_' . $eventId)));
        $safeGrp = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$payload['groupBy']);
        $filename = 'Klasemen_Medali_' . $safeEvent . '_' . $safeGrp . '_' . date('Ymd_His') . '.xls';

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo \App\Helpers\RollMedalHelper::renderMedalTallyExcelXml(
            $payload['reviewBundle']['active'],
            $payload['eventInfo'],
            $payload['labelTitle']
        );
        exit;
    }

    private function resolveEffectiveRulesForPreview(array $savedRules, string $previewMode): array {
        $effectiveRules = $savedRules;
        if ($previewMode === 'participant') {
            $effectiveRules['min_rule_enabled'] = 1;
            $effectiveRules['count_mode'] = 'participant';
            return [$effectiveRules, 'participant'];
        }
        if ($previewMode === 'contingent') {
            $effectiveRules['min_rule_enabled'] = 1;
            $effectiveRules['count_mode'] = 'contingent';
            return [$effectiveRules, 'contingent'];
        }
        if ($previewMode === 'off') {
            $effectiveRules['min_rule_enabled'] = 0;
            return [$effectiveRules, 'off'];
        }
        return [$effectiveRules, ''];
    }

    /**
     * Ekspor CSV daftar kontingen & rincian jumlah peserta per nomor lomba untuk Review Mode THB.
     */
    public function export_thb_review_csv() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) {
            die("Event not selected.");
        }

        $stmtEvt = $db->prepare("SELECT event_name, participation_type FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $eventInfo = $stmtEvt->fetch(PDO::FETCH_ASSOC) ?: [];
        $partType = $eventInfo['participation_type'] ?? 'club';
        $defaultGroup = match($partType) {
            'school' => 'school',
            'contingent_province' => 'province',
            'contingent_city' => 'city',
            default => 'club'
        };

        $groupBy = $_GET['group_by'] ?? $defaultGroup;
        $onlyDiff = !empty($_GET['only_diff']);
        $savedRules = \App\Helpers\RollMedalHelper::getThbRules($db, $eventId);
        list($effectiveRules,) = $this->resolveEffectiveRulesForPreview($savedRules, (string)($_GET['preview_mode'] ?? ''));

        $reviewBundle = \App\Helpers\RollMedalHelper::calculateStandingsWithReview($db, $eventId, [
            'groupBy'  => $groupBy,
            'thbRules' => $effectiveRules,
        ]);
        $rows = $reviewBundle['class_review'] ?? [];

        $cleanEvent = preg_replace('/[^a-zA-Z0-9_-]/', '_', $eventInfo['event_name'] ?? ('Event_' . $eventId));
        $cleanGroup = preg_replace('/[^a-zA-Z0-9_-]/', '_', $groupBy);
        $filename = "Review_Kontingen_THB_{$cleanEvent}_{$cleanGroup}_" . date('Ymd_His') . ".csv";

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($out, [
            'Nomor_Lomba',
            'Kategori',
            'Jenis_Nomor',
            'Jumlah_Peserta_Tim',
            'Jumlah_Kontingen',
            'Daftar_Kontingen',
            'Rincian_Peserta_Per_Kontingen',
            'Hasil_Mode_Peserta',
            'Hasil_Mode_Kontingen',
            'Hasil_Mode_Aktif',
            'Status_Perbandingan'
        ]);

        foreach ($rows as $cr) {
            if ($onlyDiff && empty($cr['differs_by_mode'])) {
                continue;
            }
            $contingentNames = !empty($cr['contingent_names']) ? implode(', ', $cr['contingent_names']) : '-';
            $contingentSummary = !empty($cr['contingent_summary']) ? $cr['contingent_summary'] : '-';
            fputcsv($out, [
                $cr['label'] ?? '-',
                $cr['category'] ?? '-',
                !empty($cr['is_team']) ? 'Beregu' : 'Individu',
                (int)($cr['participants_count'] ?? 0),
                (int)($cr['contingents_count'] ?? 0),
                $contingentNames,
                $contingentSummary,
                $cr['note_participant'] ?? '-',
                $cr['note_contingent'] ?? '-',
                $cr['note'] ?? '-',
                !empty($cr['differs_by_mode']) ? 'BERBEDA' : 'SAMA',
            ]);
        }

        fclose($out);
        exit;
    }

    public function save_rules() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        $groupBy = $_POST['group_by'] ?? 'club';

        if ($eventId <= 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $current = \App\Helpers\RollMedalHelper::getThbRules($db, $eventId);
            $quickMode = $_POST['quick_mode'] ?? '';

            if (in_array($quickMode, ['participant', 'contingent', 'off'], true)) {
                $rules = \App\Helpers\RollMedalHelper::normalizeThbRules([
                    'min_rule_enabled' => $quickMode === 'off' ? 0 : 1,
                    'min_gold'         => $current['min_gold'],
                    'min_silver'       => $current['min_silver'],
                    'min_bronze'       => $current['min_bronze'],
                    'exclude_mix_club' => $current['exclude_mix_club'],
                    'count_mode'       => $quickMode === 'contingent' ? 'contingent' : 'participant',
                ]);
            } else {
                $rules = \App\Helpers\RollMedalHelper::normalizeThbRules([
                    'min_rule_enabled' => isset($_POST['thb_min_rule_enabled']) ? 1 : 0,
                    'min_gold'         => $_POST['thb_min_gold'] ?? 3,
                    'min_silver'       => $_POST['thb_min_silver'] ?? 4,
                    'min_bronze'       => $_POST['thb_min_bronze'] ?? 5,
                    'exclude_mix_club' => isset($_POST['thb_exclude_mix_club']) ? 1 : 0,
                    'count_mode'       => $_POST['thb_count_mode'] ?? ($current['count_mode'] ?? 'participant'),
                ]);
            }

            $stmt = $db->prepare("UPDATE roll_events SET thb_min_rule_enabled = ?, thb_min_gold = ?, thb_min_silver = ?, thb_min_bronze = ?, thb_exclude_mix_club = ?, thb_count_mode = ? WHERE id = ?");
            $stmt->execute([
                $rules['min_rule_enabled'],
                $rules['min_gold'],
                $rules['min_silver'],
                $rules['min_bronze'],
                $rules['exclude_mix_club'],
                $rules['count_mode'],
                $eventId,
            ]);

            $_SESSION['flash_message'] = "Pengaturan Aturan THB berhasil disimpan & klasemen diperbarui.";
            $_SESSION['flash_type'] = "success";
        }

        header("Location: " . getenv('APP_URL') . "/roll/admin/medal_tally?group_by=" . urlencode($groupBy));
        exit;
    }

    private function buildBestSkaterPayload($db, int $eventId): array {
        $category = $_GET['category'] ?? '';
        $group = $_GET['group'] ?? '';
        $genderFilter = $_GET['gender'] ?? '';
        $hasSubmitted = isset($_GET['submitted']);
        $includeIndividu = $hasSubmitted ? !empty($_GET['include_individu']) : true;
        $includeTeam = $hasSubmitted ? !empty($_GET['include_team']) : false;

        $stmtEvt = $db->prepare("SELECT * FROM roll_events WHERE id = ?");
        $stmtEvt->execute([$eventId]);
        $eventInfo = $stmtEvt->fetch(PDO::FETCH_ASSOC) ?: [];

        $partType = $eventInfo['participation_type'] ?? 'club';
        $groupBy = match($partType) {
            'school' => 'school',
            'contingent_province' => 'province',
            'contingent_city' => 'city',
            default => 'club'
        };

        $bestCalc = \App\Helpers\RollMedalHelper::calculateBestSkaters($db, $eventId, [
            'category'         => $category,
            'group'            => $group,
            'gender'           => $genderFilter,
            'include_individu' => $includeIndividu,
            'include_team'     => $includeTeam,
            'groupBy'          => $groupBy,
        ]);

        return [
            'eventInfo'        => $eventInfo,
            'bestCalc'         => $bestCalc,
            'selectedCategory' => $category,
            'selectedGroup'    => $group,
            'selectedGender'   => $genderFilter,
            'includeIndividu'  => $includeIndividu,
            'includeTeam'      => $includeTeam,
            'hasSubmitted'     => $hasSubmitted,
        ];
    }

    public function best_skater() {
        $db = Database::getInstance()->getConnection();
        $eventId = $_SESSION['roll_admin_active_event_id'] ?? 0;

        if ($eventId == 0) {
            $_SESSION['flash_message'] = "Pilih Event terlebih dahulu!";
            $_SESSION['flash_type'] = "warning";
            header("Location: " . getenv('APP_URL') . "/roll/admin/dashboard");
            exit;
        }

        $payload = $this->buildBestSkaterPayload($db, (int)$eventId);
        $bestCalc = $payload['bestCalc'];

        // Fetch Filter Options
        $stmtCats = $db->prepare("SELECT DISTINCT sc.class_name FROM roll_event_details ed JOIN roll_ref_skate_classes sc ON ed.skate_class_id = sc.id WHERE ed.event_id = ? ORDER BY sc.class_name");
        $stmtCats->execute([$eventId]);
        $filterCategories = $stmtCats->fetchAll(PDO::FETCH_COLUMN);

        $stmtGroups = $db->prepare("SELECT DISTINCT ag.group_name FROM roll_event_details ed JOIN roll_ref_age_groups ag ON ed.age_group_id = ag.id WHERE ed.event_id = ? ORDER BY ag.group_name");
        $stmtGroups->execute([$eventId]);
        $filterGroups = $stmtGroups->fetchAll(PDO::FETCH_COLUMN);

        return $this->view('roll/admin/medal_tally/best_skater', [
            'groupedMVP'       => $bestCalc['grouped_mvp'] ?? [],
            'classBreakdown'   => $bestCalc['class_breakdown'] ?? [],
            'mvpSummary'       => $bestCalc['summary'] ?? [],
            'thbRules'         => $bestCalc['thb_rules'] ?? [],
            'includeIndividu'  => $payload['includeIndividu'],
            'includeTeam'      => $payload['includeTeam'],
            'hasSubmitted'     => $payload['hasSubmitted'],
            'eventInfo'        => $payload['eventInfo'],
            'eventId'          => $eventId,
            'filterCategories' => $filterCategories,
            'filterGroups'     => $filterGroups,
            'selectedCategory' => $payload['selectedCategory'],
            'selectedGroup'    => $payload['selectedGroup'],
            'selectedGender'   => $payload['selectedGender']
        ]);
    }

    public function export_best_skater_xls() {
        $db = Database::getInstance()->getConnection();
        $eventId = (int)($_SESSION['roll_admin_active_event_id'] ?? 0);
        if ($eventId <= 0) {
            die("Event not selected.");
        }

        $payload = $this->buildBestSkaterPayload($db, $eventId);
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)($payload['eventInfo']['event_name'] ?? ('Event_' . $eventId)));
        $filename = 'Best_Skater_MVP_' . $safeName . '_' . date('Ymd_His') . '.xls';

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo \App\Helpers\RollMedalHelper::renderBestSkaterExcelXml($payload['bestCalc'], $payload['eventInfo']);
        exit;
    }
}
