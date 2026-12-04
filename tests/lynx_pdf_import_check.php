<?php
require_once __DIR__ . '/../app/Helpers/RollMedalHelper.php';

use App\Helpers\RollMedalHelper;

$passed = 0;
$check = function (bool $cond, string $label) use (&$passed) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
};

// 1. parseLynxTimeAndStatus cases
$t1 = RollMedalHelper::parseLynxTimeAndStatus('15.132', '1');
$check($t1['time'] === '00.15.132', '15.132 -> 00.15.132');
$check($t1['status'] === 'OK', '15.132 status is OK');
$check($t1['rank'] === 1, 'place 1 -> rank 1');
$check($t1['keep_status_if_existing'] === false, '15.132 does not force keep_status_if_existing');

$t2 = RollMedalHelper::parseLynxTimeAndStatus('1:37.675', '2');
$check($t2['time'] === '01.37.675', '1:37.675 -> 01.37.675');
$check($t2['status'] === 'OK', '1:37.675 status is OK');
$check($t2['rank'] === 2, 'place 2 -> rank 2');

$t3 = RollMedalHelper::parseLynxTimeAndStatus('00.21.911*', '1');
$check($t3['time'] === '00.21.911', '00.21.911* strips trailing marker');
$check($t3['status'] === 'OK', '00.21.911* status is OK');

$tNt = RollMedalHelper::parseLynxTimeAndStatus('NT', '---');
$check($tNt['time'] === '00.00.000', 'NT -> 00.00.000');
$check($tNt['status'] === 'OK', 'NT default status OK');
$check($tNt['rank'] === null, '--- place -> rank null');
$check($tNt['keep_status_if_existing'] === true, 'NT + --- preserves existing non-OK status');

$tDsq = RollMedalHelper::parseLynxTimeAndStatus('DSQ', '');
$check($tDsq['status'] === 'DQ' && $tDsq['time'] === '00.00.000', 'DSQ normalizes to DQ');

$tDns = RollMedalHelper::parseLynxTimeAndStatus('DNS', 'DNS');
$check($tDns['status'] === 'DNS', 'DNS normalizes to DNS');

$tScr = RollMedalHelper::parseLynxTimeAndStatus('', 'SCR');
$check($tScr['status'] === 'DNS', 'SCR normalizes to DNS');

$tDnf = RollMedalHelper::parseLynxTimeAndStatus('DNF', '');
$check($tDnf['status'] === 'DNF', 'DNF normalizes to DNF');

// 2. FinishLynx PDF template rows (Event 113 KU A PUTRI)
$pdfTemplateRows = [
    ['PIN 2026'],
    ['JIRTA JAKARTA'],
    ['Results'],
    ['Event 113 KU A PUTRI'],
    ['Final'],
    ['Place', 'Name', 'Affiliation', 'Time', 'Points'],
    ['1', '', '97 Final', '15.132', '10'],
    ['---', '', '89 Final', 'NT', ''],
    ['---', '', '42 Final', 'NT', ''],
    ['Copyright (c) 2002-2022 Lynx System Developers, Inc.', 'Page 1 of 1'],
];
$parsedPdf = RollMedalHelper::parseLynxTableRows($pdfTemplateRows);
$check($parsedPdf['header_found'] === true, 'PDF header Place/Name/Affiliation/Time/Points detected');
$check(count($parsedPdf['entries']) === 3, 'PDF template extracts 3 athlete rows and skips metadata/footer');
$e0 = $parsedPdf['entries'][0];
$check($e0['bib'] === '97' && $e0['heat'] === 'Final', 'Row 0 extracts bib=97 and heat=Final');
$check($e0['time'] === '00.15.132' && $e0['status'] === 'OK', 'Row 0 time=00.15.132 and status=OK');
$check($e0['rank'] === 1 && $e0['point'] === 10, 'Row 0 rank=1 and point=10');

$e1 = $parsedPdf['entries'][1];
$check($e1['bib'] === '89' && $e1['heat'] === 'Final', 'Row 1 extracts bib=89 and heat=Final');
$check($e1['time'] === '00.00.000' && $e1['keep_status_if_existing'] === true, 'Row 1 NT preserves existing status');
$check($e1['rank'] === null && $e1['point'] === null, 'Row 1 blank rank and point are null');

// 3. Multi-page / repeated headers with Heat 1 & Heat 2
$multiPageRows = [
    ['Place', 'Name', 'Affiliation', 'Time', 'Points'],
    ['1', 'ATHLETE A', '101 Heat 1', '14.500', ''],
    ['DNS', 'ATHLETE B', '102 Heat 1', 'DNS', ''],
    ['Copyright (c) 2002-2022 Lynx System Developers, Inc.', 'Page 1 of 2'],
    ['', '', '02/12/2026', '', ''],
    ['Results'],
    ['Event 114', 'Heat 2'],
    ['Place', 'Name', 'Affiliation', 'Time', 'Points'],
    ['1', 'ATHLETE C', '205 Heat 2', '13.980', ''],
    ['Copyright (c) 2002-2022 Lynx System Developers, Inc.', 'Page 2 of 2'],
];
$parsedMulti = RollMedalHelper::parseLynxTableRows($multiPageRows);
$check(count($parsedMulti['entries']) === 3, 'Multi-page ignores repeated headers and footers');
$check($parsedMulti['entries'][0]['bib'] === '101' && $parsedMulti['entries'][0]['heat'] === 'Heat 1', 'Page 1 heat 1 parsed');
$check($parsedMulti['entries'][1]['bib'] === '102' && $parsedMulti['entries'][1]['status'] === 'DNS', 'Page 1 DNS parsed');
$check($parsedMulti['entries'][2]['bib'] === '205' && $parsedMulti['entries'][2]['heat'] === 'Heat 2', 'Page 2 heat 2 parsed');

// 4. Standard FinishLynx CSV rows & collapsed token fallback
$csvRows = [
    ['Place', 'Id', 'First Name', 'Last Name', 'Affiliation', 'Time'],
    ['1', '187', 'MAUZA', 'RAHMAN', 'SUMUT', '00.21.911*'],
    ['2', '004', 'ARSHAKA', 'KEENANDRA', 'JAMBI', '1:37.675'],
    ['', '054', 'TEST', 'DSQ', 'JATENG', 'DSQ'],
    ['DNS', '222', 'TEST', 'DNS', 'JABAR', ''],
    ['1', '97 Final', '15.132'], // fallback without matching header widths
];
$parsedCsv = RollMedalHelper::parseLynxTableRows($csvRows);
$check(count($parsedCsv['entries']) === 5, 'CSV + collapsed fallback returns 5 entries');
$check($parsedCsv['entries'][0]['bib'] === '187' && $parsedCsv['entries'][0]['time'] === '00.21.911', 'CSV row 0 ok');
$check($parsedCsv['entries'][1]['bib'] === '004' && $parsedCsv['entries'][1]['time'] === '01.37.675', 'CSV row 1 ok');
$check($parsedCsv['entries'][2]['bib'] === '054' && $parsedCsv['entries'][2]['status'] === 'DQ', 'CSV row 2 DSQ -> DQ');
$check($parsedCsv['entries'][3]['bib'] === '222' && $parsedCsv['entries'][3]['status'] === 'DNS', 'CSV row 3 DNS -> DNS');
$check($parsedCsv['entries'][4]['bib'] === '97' && $parsedCsv['entries'][4]['time'] === '00.15.132', 'Collapsed "97 Final" token fallback extracts bib=97 and time');

// 5. Full Event 113 KU A PUTRI FinishLynx PDF (11 rows, 2-digit ms & blank trailing Points)
$fullPdfRows = [
    ['Place', 'Name', 'Affiliation', 'Time', 'Points'],
    ['1', '', '329 Final', '19.99', '10'],
    ['2', '', '97 Final', '20.13', '8'],
    ['3', '', '89 Final', '25.36', '6'],
    ['4', '', '43 Final', '33.68', '5'],
    ['5', '', '271 Final', '34.77', '4'],
    ['6', '', '311 Final', '35.56', '3'],
    ['7', '', '255 Final', '44.99', '2'],
    ['8', '', '42 Final', '55.25', '1'],
    ['9', '', '333 Final', '1:09.56', ''],
    ['10', '', '279 Final', '1:10.99', ''],
    ['11', '', '50 Final', '1:20.90', ''],
];
$parsedFull = RollMedalHelper::parseLynxTableRows($fullPdfRows);
$check(count($parsedFull['entries']) === 11, 'Full PDF extracts all 11 rows');
$check($parsedFull['entries'][0]['bib'] === '329' && $parsedFull['entries'][0]['time'] === '00.19.990' && $parsedFull['entries'][0]['point'] === 10, 'Full PDF row 1 ok');
$check($parsedFull['entries'][5]['bib'] === '311' && $parsedFull['entries'][5]['time'] === '00.35.560' && $parsedFull['entries'][5]['rank'] === 6, 'Full PDF row 6 BIB 311 ok');
$check($parsedFull['entries'][8]['bib'] === '333' && $parsedFull['entries'][8]['time'] === '01.09.560' && $parsedFull['entries'][8]['point'] === null, 'Full PDF row 9 mm:ss.cc & blank point ok');
$check($parsedFull['entries'][10]['bib'] === '50' && $parsedFull['entries'][10]['time'] === '01.20.900' && $parsedFull['entries'][10]['rank'] === 11, 'Full PDF row 11 ok');

// 6. New Event 301 FinishLynx PDF format: Place | Name ("BIB, NAMA") | Affiliation ("Heat N") | Time ("41.835 q")
$tQual = RollMedalHelper::parseLynxTimeAndStatus('41.835 q', '1');
$check($tQual['time'] === '00.41.835' && $tQual['status'] === 'OK' && $tQual['rank'] === 1, '41.835 q -> 00.41.835 OK');
$tQualNoSpace = RollMedalHelper::parseLynxTimeAndStatus('1:05.120q', '2');
$check($tQualNoSpace['time'] === '01.05.120' && $tQualNoSpace['status'] === 'OK' && $tQualNoSpace['rank'] === 2, '1:05.120q -> 01.05.120 OK');

$newFormatRows = [
    ['04/12/2026'],
    ['14:11:12'],
    ['INDONESIA OPEN'],
    ['JIRTA JAKARTA'],
    ['Results'],
    ['Event 301 A PUTRI'],
    ['Prelims'],
    ['Place', 'Name', 'Affiliation', 'Time'],
    ['1', '1293, ASSYIFA NUHA SALSABILA', 'Heat 2', '41.835 q'],
    ['2', '1285, ALYSSA PUTRI KHOIRUNNISSAHeat 1', '', '42.124q'],
    ['9', '211, Mahveen Rumaisha', 'Heat 2', '43.932'],
    ['16', '1405, ?RANIA PRAMIDITA EDISTY', 'Heat 1', '46.621'],
    ['---', '999, TEST NO TIME', 'Heat 3', 'NT'],
    ['DNS', '888, TEST DNS SKATER', 'Heat 3', ''],
    ['18', '1396, RAZETA CHAVA AL HAQI', 'Heat 2', '46.791'],
    ['Copyright (c) 2002-2015 Lynx System Developers, Inc.', 'Page 1 of 1'],
];
$parsedNew = RollMedalHelper::parseLynxTableRows($newFormatRows);
$check($parsedNew['header_found'] === true, 'New Event 301 header Place/Name/Affiliation/Time detected');
$check(count($parsedNew['entries']) === 7, 'New Event 301 extracts all 7 test rows');
$check($parsedNew['entries'][0]['bib'] === '1293' && $parsedNew['entries'][0]['heat'] === 'Heat 2' && $parsedNew['entries'][0]['time'] === '00.41.835', 'Row 1 BIB 1293 Heat 2 ok');
$check($parsedNew['entries'][1]['bib'] === '1285' && $parsedNew['entries'][1]['heat'] === 'Heat 1' && $parsedNew['entries'][1]['time'] === '00.42.124', 'Row 2 merged Name+Heat 1 extracts BIB 1285 & Heat 1 ok');
$check($parsedNew['entries'][2]['bib'] === '211' && $parsedNew['entries'][2]['heat'] === 'Heat 2' && $parsedNew['entries'][2]['rank'] === 9, 'Row 9 BIB 211 ok');
$check($parsedNew['entries'][3]['bib'] === '1405' && $parsedNew['entries'][3]['heat'] === 'Heat 1' && $parsedNew['entries'][3]['time'] === '00.46.621', 'Row 16 BIB 1405 (? prefix) ok');
$check($parsedNew['entries'][4]['bib'] === '999' && $parsedNew['entries'][4]['keep_status_if_existing'] === true, 'New format NT row preserves existing status');
$check($parsedNew['entries'][5]['bib'] === '888' && $parsedNew['entries'][5]['status'] === 'DNS' && $parsedNew['entries'][5]['heat'] === 'Heat 3', 'New format DNS row extracts BIB 888 & Heat 3');

// 7. New Event 401 FinishLynx PDF format: BIB_NAME underscore separator ("716_NAZEA SYAQUILLA ZAHIN") + merged Heat + NT
$underscoreRows = [
    ['04/12/2026'],
    ['19:42:33'],
    ['INDONESIA OPEN'],
    ['JIRTA JAKARTA'],
    ['Results'],
    ['Event 401 A PUTRI'],
    ['Prelims'],
    ['Place', 'Name', 'Affiliation', 'Time'],
    ['1', '716_NAZEA SYAQUILLA ZAHIN', 'Heat 1', '12.445 q'],
    ['2', '621_KEINARRA SHAQEENA PRIA', 'Heat 1', '13.233q'],
    ['3', '773_INDIRA KHAWLA BAHIRA PARINDURI', 'Heat 1', '13.781 q'],
    ['---', '708_ALMIRA CARABELLA BRILIANIHeat 2', '', 'NT'],
    ['---', '1138_ZELMIRA SAVRINADHEA IQBALHeat 2', '', 'NT'],
    ['Copyright (c) 2002-2022 Lynx System Developers, Inc.', 'Page 1 of 1'],
];
$parsedUnderscore = RollMedalHelper::parseLynxTableRows($underscoreRows);
$check($parsedUnderscore['header_found'] === true, 'Event 401 header detected');
$check(count($parsedUnderscore['entries']) === 5, 'Event 401 extracts all 5 rows');
$check($parsedUnderscore['entries'][0]['bib'] === '716' && $parsedUnderscore['entries'][0]['heat'] === 'Heat 1' && $parsedUnderscore['entries'][0]['time'] === '00.12.445', 'Underscore row 1 BIB 716 ok');
$check($parsedUnderscore['entries'][1]['bib'] === '621' && $parsedUnderscore['entries'][1]['time'] === '00.13.233', 'Underscore row 2 BIB 621 ok');
$check($parsedUnderscore['entries'][3]['bib'] === '708' && $parsedUnderscore['entries'][3]['heat'] === 'Heat 2' && $parsedUnderscore['entries'][3]['keep_status_if_existing'] === true, 'Underscore merged Name+Heat 2 extracts BIB 708 & Heat 2');
$check($parsedUnderscore['entries'][4]['bib'] === '1138' && $parsedUnderscore['entries'][4]['heat'] === 'Heat 2', 'Underscore merged BIB 1138 & Heat 2 ok');

echo "ALL {$passed} CHECKS PASSED\n";
