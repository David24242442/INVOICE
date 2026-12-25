<?php
try{
	$bdd = new PDO('mysql:host=localhost;dbname=invcentral;charset=utf8', 'root', '',array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
}
catch(Exception $e)
{
	die('erreur : '.$e->getMessage());
}
function formatDate($dateStr) {
    return preg_replace('/^(\d{4})(\d{2})(\d{2})$/', '$1-$2-$3', $dateStr);
}
function aDate($dateStr){
	$date = DateTime::createFromFormat('Y-m-d', $dateStr);
	return strtoupper($date->format('d-M-y'));
}
function aDateS($dateStr){
	$date = DateTime::createFromFormat('Y-m-d', $dateStr);
	return strtoupper($date->format('d/M/y'));
}

$shops = [
    'ACH' => 'ACHIMOTA',
    'SPX' => 'SPINTEX NEW',
    'TKW' => 'MELCOM Tarkwa STORE',
    'FAR' => 'Frafraha',
    'WNC' => 'Melcom Wenchi',
    'NKW' => 'NKAWKAW STORE -- New',
    'CAP' => 'CAPE COAST STORE',
    'E02' => 'Melcom  ELECTRIC- TEMA',
    'OLE' => 'Melcom Olebu ( Ablekuma )',
    'MM3' => 'Kumasi Mall',
    'NAN' => 'Nanakrom',
    'TC2' => 'Techiman -New',
    'KSO' => 'Kumasi 6 - Suame',
    'KF2' => 'KOFORIDUA STORE - II',
    'AFL' => 'ASHONGMAN',
    'EL2' => 'East Legon - Specialty',
    'CLC' => 'WA SHOP',
    'AMA' => 'AMASAMAN',
    'MKL' => 'LAPAZ Shop',
    'SU2' => 'SUNIYANI II STORE',
    'TM2' => 'Melcom Tepa',
    'ASF' => 'MELCOM ASSIN FOSU STORE',
    'BIB' => 'Melcom Bibiani',
    'KS5' => 'KUMASI V STORE',
    'HAA' => 'HAATSO',
    'AKE' => 'MELCOM ASAMANKESE',
    'TML' => 'TAMALE STORE',
    'MM1' => 'Accra Mall',
    'M02' => 'Melcom Mini-2',
    'KA2' => 'MELCOM KASOA-II SHOP',
    'MDN' => 'MADINA STORE',
    'KSI' => 'KUMASI STORE',
    'LCC' => 'ACCRA STORE',
    'AF2' => 'AFLAO STORE',
    'SD2' => 'SWEDRU STORE',
    'SPN' => 'SpiNTEX NEW Mall',
    'TMA' => 'MANKESSIM',
    'WHL' => 'WEIJA SHOP',
    'BOL' => 'NEW BOLGA',
    'M04' => 'Melcom Sakumono',
    'KS8' => 'Tafo -Kumasi 8',
    'SWO' => 'Melcom Sefwi wisao',
    'KS3' => 'MELCOM KUMASI III Store',
    'KS7' => 'Kumasi Santasi',
    'HOV' => 'HOV STORE',
    'MAS' => 'Melcom Adenta',
    'TKD' => 'TAKORADI STORE',
    'KS4' => 'Kumasi KS4 STORE',
    'AFI' => 'Afienya',
    'MSS' => 'Melcom Shiashie',
    'TMP' => 'TEMA PLUS STORE',
    'KS2' => 'KUMASI II STORE',
    'BRE' => 'Melcom Berkum',
    'LFS' => 'Melcom Plus',
    'MM2' => 'Achimota Mall',
    'HOE' => 'HOHOE STORE',
    'HAM' => 'Hampton Square',
    'ASH' => 'ASHAIMAN BRANCH',
    'KSS' => 'Kissieman',
];
?>