<?php
require_once __DIR__ . '/../app/Helpers/RollTeamHelper.php';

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

echo "ALL AFFILIATION & RESERVE CHECKS PASSED ({$passed} assertions)\n";
