<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';
require_once __DIR__ . '/../app/Helpers/RollScheduleHelper.php';

use App\Helpers\RollScheduleHelper;
use App\Helpers\RollTeamHelper;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. User-derived province affiliation in contingent_province mode
$affFromUserProv = RollTeamHelper::resolveEntryAffiliation([
    'club_name'     => 'PENGPROV JAWA BARAT',
    'club_province' => 'Jawa Barat',
    'club_city'     => 'Kota Bandung',
    'provinsi'      => 'DKI Jakarta', // profil atlet berbeda / lama
], 'contingent_province');
$check($affFromUserProv === 'Jawa Barat', 'Uses registering user club_province over skater.provinsi');

$affFallbackUserClub = RollTeamHelper::resolveEntryAffiliation([
    'club_name'     => 'KONTINGEN BALI',
    'club_province' => '',
    'provinsi'      => 'Surabaya',
], 'contingent_province');
$check($affFallbackUserClub === 'KONTINGEN BALI', 'Falls back to user club_name before noisy skater.provinsi');

$affFallbackSkaterProv = RollTeamHelper::resolveEntryAffiliation([
    'club_name'     => '',
    'club_province' => '',
    'provinsi'      => 'Jawa Tengah',
], 'contingent_province');
$check($affFallbackSkaterProv === 'Jawa Tengah', 'Falls back to skater.provinsi when user club fields are empty');

// 2. Attach missing reserve (cadangan) to existing heat & mark CADANGAN badge accurately
$quotas = RollTeamHelper::getDefaultQuotas();
$relayQuota = RollTeamHelper::getQuotaForDistance('Relay 3000m', $quotas);

$pelotonHeats = [
    'Heat 1' => [
        ['entry_id' => 1, 'race_class_id' => 10, 'skater_id' => 101, 'skater_name' => 'Inti A', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_jabar', 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
        ['entry_id' => 2, 'race_class_id' => 10, 'skater_id' => 102, 'skater_name' => 'Inti B', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_jabar', 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
        ['entry_id' => 3, 'race_class_id' => 10, 'skater_id' => 103, 'skater_name' => 'Inti C', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_jabar', 'team_role' => 'inti', 'distance_name' => 'Relay 3000m'],
    ],
];
$allPaid = array_merge($pelotonHeats['Heat 1'], [
    ['entry_id' => 4, 'race_class_id' => 10, 'skater_id' => 104, 'skater_name' => 'Cadangan D', 'team_name' => 'Tim Jabar', 'team_group_id' => 'tg_jabar', 'team_role' => 'cadangan', 'distance_name' => 'Relay 3000m'],
]);

$heatsWithReserves = RollTeamHelper::attachMissingReservesToHeats($pelotonHeats, $allPaid, $quotas);
$check(count($heatsWithReserves['Heat 1']) === 4, 'Cadangan athlete attached into Heat 1');

$groups = RollTeamHelper::groupEntriesByTeam($heatsWithReserves['Heat 1'], $quotas);
$check(count($groups) === 1 && count($groups[0]['members']) === 4, 'Team stays unified as 1 team of 4 instead of splitting cadangan');
$check(RollTeamHelper::isReserveMember($groups[0]['members'][0], 0, $relayQuota) === false, 'First member is Inti');
$check(RollTeamHelper::isReserveMember($groups[0]['members'][3], 3, $relayQuota) === true, 'Fourth member is tagged CADANGAN');

// Legacy reserve without team_role (> inti quota)
$legacyReserve = ['skater_id' => 204, 'team_role' => null];
$check(RollTeamHelper::isReserveMember($legacyReserve, 3, $relayQuota) === true, 'Legacy 4th member without team_role is also tagged CADANGAN');
$check(RollTeamHelper::isReserveMember($legacyReserve, 2, $relayQuota) === false, 'Legacy 3rd member within inti quota is not CADANGAN');

// 3. Cross-club Relay legacy entries without team_group_id and empty/duplicate team_name must stay separate
$crossClubEntries = [
    ['entry_id' => 11, 'race_class_id' => 20, 'skater_id' => 301, 'club_id' => 1, 'club_name' => 'Klub Alpha', 'skater_name' => 'A1', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'distance_name' => 'Relay 3000m'],
    ['entry_id' => 12, 'race_class_id' => 20, 'skater_id' => 302, 'club_id' => 1, 'club_name' => 'Klub Alpha', 'skater_name' => 'A2', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'distance_name' => 'Relay 3000m'],
    ['entry_id' => 13, 'race_class_id' => 20, 'skater_id' => 303, 'club_id' => 2, 'club_name' => 'Klub Beta',  'skater_name' => 'B1', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'distance_name' => 'Relay 3000m'],
    ['entry_id' => 14, 'race_class_id' => 20, 'skater_id' => 304, 'club_id' => 2, 'club_name' => 'Klub Beta',  'skater_name' => 'B2', 'team_name' => '', 'team_group_id' => null, 'team_role' => null, 'distance_name' => 'Relay 3000m'],
];
$crossClubTeams = RollTeamHelper::groupEntriesByTeam($crossClubEntries, $quotas);
$check(count($crossClubTeams) === 2, 'Different clubs with empty team_group_id & team_name are never merged into 1 Relay team');

// 4. Two 3-skater Relay teams (role = inti) in same club/timestamp must split 3+3, not 4+2
$sameClubTwoTeams = [];
for ($i = 1; $i <= 6; $i++) {
    $sameClubTwoTeams[] = [
        'entry_id'      => 20 + $i,
        'race_class_id' => 21,
        'skater_id'     => 400 + $i,
        'club_id'       => 5,
        'club_name'     => 'Klub Gamma',
        'skater_name'   => 'G' . $i,
        'team_name'     => 'Regu Gamma',
        'team_group_id' => null,
        'team_role'     => 'inti',
        'created_at'    => '2026-12-01 10:00:00',
        'distance_name' => 'Relay 3000m',
    ];
}
$splitIntiTeams = RollTeamHelper::groupEntriesByTeam($sameClubTwoTeams, $quotas);
$check(count($splitIntiTeams) === 2 && count($splitIntiTeams[0]['members']) === 3 && count($splitIntiTeams[1]['members']) === 3, 'Two 3-inti Relay teams split 3+3 cleanly without stealing 4th skater as cadangan');

// 5. Relay round label on printFull: > 4 teams under direct_final vs preliminary_final
$makeTeamHeat = static function (array $clubIds): array {
    $rows = [];
    foreach ($clubIds as $cid) {
        for ($k = 1; $k <= 3; $k++) {
            $rows[] = [
                'entry_id'      => $cid * 10 + $k,
                'race_class_id' => 30,
                'skater_id'     => $cid * 10 + $k,
                'club_id'       => $cid,
                'club_name'     => 'Prov ' . $cid,
                'team_name'     => '',
                'team_group_id' => null,
                'team_role'     => 'inti',
                'distance_name' => 'Relay 3000m',
            ];
        }
    }
    return $rows;
};
$relayHeats = [
    'Heat 1' => $makeTeamHeat([1, 2, 3]),
    'Heat 2' => $makeTeamHeat([4, 5]),
];
$relayMetaDirect = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', $relayHeats, [
    'distance_name'   => 'Relay 3000m',
    'roller_name'     => 'Speed',
    'race_type'       => 'endurance',
    'schedule_config' => ['relay_mode' => 'direct_final', 'relay_final_quota' => 4],
    'team_quotas'     => $quotas,
]);
$check($relayMetaDirect['label'] === 'FINAL' && $relayMetaDirect['is_direct_final'] === false, 'Relay 5 teams with direct_final renders FINAL header with multi-heat split');

$relayMetaPrelim = RollScheduleHelper::resolveRaceBookRoundMeta('Kualifikasi', $relayHeats, [
    'distance_name'   => 'Relay 3000m',
    'roller_name'     => 'Speed',
    'race_type'       => 'endurance',
    'schedule_config' => ['relay_mode' => 'preliminary_final', 'relay_final_quota' => 4],
    'team_quotas'     => $quotas,
]);
$check($relayMetaPrelim['label'] === 'KUALIFIKASI' && $relayMetaPrelim['is_direct_final'] === false, 'Relay 5 teams with preliminary_final renders KUALIFIKASI header cleanly');

// 6. Fallback BIB lookup when Relay entry has empty bib_number while skater already has BIB in event
$bibLookup = [
    'by_skater' => [518 => '327'],
    'by_name'   => ['sania lituhayu prameswari' => '327', 'audi marissa azzahra' => '325'],
];
$check(RollTeamHelper::resolveBibFromLookup(['skater_id' => 518, 'skater_name' => 'SANIA LITUHAYU PRAMESWARI', 'bib_number' => null], $bibLookup) === '327', 'Empty Relay BIB resolved via skater_id from event lookup');
$check(RollTeamHelper::resolveBibFromLookup(['skater_id' => 999, 'skater_name' => '  AUDI MARISSA   AZZAHRA ', 'bib_number' => ''], $bibLookup) === '325', 'Empty Relay BIB resolved via normalized skater_name fallback');
$check(RollTeamHelper::resolveBibFromLookup(['skater_id' => 518, 'skater_name' => 'SANIA LITUHAYU PRAMESWARI', 'bib_number' => '081'], $bibLookup) === '081', 'Explicit entry BIB preserved over fallback');

echo "ALL AFFILIATION & RESERVE CHECKS PASSED ({$passed} assertions)\n";
