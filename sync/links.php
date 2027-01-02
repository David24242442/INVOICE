<?php
// links.php - Store server definitions (grouped by Ghana Regions, invoice server .6 IPs)

$links = [
    // Greater Accra - Mall Shops (7)
    'SPN' => ['192.168.82.6', 'Spintex Mall', 'accra_mall'],
    'LFS' => ['192.168.12.6', 'MELCOM PLUS', 'accra_mall'],
    'MSS' => ['192.168.72.6', 'EAST LEAGON BOUNDRY ROAD', 'accra_mall'],
    'WHL' => ['192.168.43.6', 'WEIJA SHOP', 'accra_mall'],
    'MM1' => ['192.168.100.6', 'ACCRA MALL', 'accra_mall'],
    'MM2' => ['192.168.101.6', 'ACHIMOTA MALL', 'accra_mall'],
    'MHT' => ['192.168.64.6', 'WESTHILLS MALL', 'accra_mall'],

    // Greater Accra - Shops (23)
    'MKL' => ['192.168.3.6', 'LAPAZ SHOP', 'accra_shops'],
    'LCC' => ['192.168.4.6', 'ACCRA STORE', 'accra_shops'],
    'ASH' => ['192.168.9.6', 'ASHAIMAN', 'accra_shops'],
    'TMP' => ['192.168.11.6', 'TEMA PLUS', 'accra_shops'],
    'MDN' => ['192.168.13.6', 'MELCOM MADINA', 'accra_shops'],
    'ACH' => ['192.168.27.6', 'ACHIMOTA SHOP', 'accra_shops'],
    'ELS' => ['192.168.29.6', 'EAST LEGON', 'accra_shops'],
    'KSS' => ['192.168.36.6', 'Melcom KISSIEMAN', 'accra_shops'],
    'AFL' => ['192.168.44.6', 'Melcom ASHONGMAN', 'accra_shops'],
    'SUN' => ['192.168.46.6', 'LABADI', 'accra_shops'],
    'SPX' => ['192.168.47.6', 'SPINTEX NEW', 'accra_shops'],
    'EL2' => ['192.168.49.6', 'EAST LEGON SPECIALTY', 'accra_shops'],
    'NAN' => ['192.168.50.6', 'NANAKROM', 'accra_shops'],
    'AFI' => ['192.168.51.6', 'MELCOM MATAHEKO', 'accra_shops'],
    'FAR' => ['192.168.54.6', 'Melcom FRAFRAHA', 'accra_shops'],
    'OLE' => ['192.168.56.6', 'OLEBU', 'accra_shops'],
    'GBA' => ['192.168.58.6', 'MELCOM GBAWE', 'accra_shops'],
    'HAA' => ['192.168.60.6', 'HAATSO', 'accra_shops'],
    'AMA' => ['192.168.61.6', 'AMASAMAN', 'accra_shops'],
    'HAM' => ['192.168.67.6', 'HAMPTON SQUARE', 'accra_shops'],
    'MAS' => ['192.168.68.6', 'MELCOM ADENTA', 'accra_shops'],
    'MUS' => ['192.168.69.6', 'MELCOM UPSA', 'accra_shops'],
    'E02' => ['192.168.91.4', 'Tema Community 25', 'accra_shops'],

    // Greater Accra - Mini (10)
    'M02' => ['192.168.66.6', 'MELCOM MINI-2', 'accra_mini'],
    'ADB' => ['192.168.73.6', 'MELCOM ASHALEY BOTWE', 'accra_mini'],
    'M03' => ['192.168.78.6', 'Melcom LABONE', 'accra_mini'],
    'M04' => ['192.168.79.6', 'MELCOM Baatsona Mini', 'accra_mini'],
    'M05' => ['192.168.81.6', 'MELCOM DANSOMAN MINI', 'accra_mini'],
    'KCS' => ['192.168.88.6', 'MELCOM DOME MINI', 'accra_mini'],
    'M06' => ['192.168.90.6', 'Melcom KASOA MINI', 'accra_mini'],
    'M07' => ['192.168.91.6', 'Melcom Community 25', 'accra_mini'],
    'KAS' => ['192.168.95.6', 'MELCOM KAS', 'accra_mini'],
    'M01' => ['192.168.104.6', 'Melcom LASHIBI', 'accra_mini'],

    // Ashanti Region (10)
    'MM3' => ['192.168.102.6', 'KUMASI MALL', 'kumasi'],
    'KSI' => ['192.168.15.6', 'MELCOM KUMASI ADUM', 'kumasi'],
    'KS5' => ['192.168.19.6', 'MELCOM KUMASI MANHYIA', 'kumasi'],
    'KS3' => ['192.168.20.6', 'MELCOM KUMASI TANOSO ABUAKHWA', 'kumasi'],
    'KSO' => ['192.168.21.6', 'MELCOM KUMASI SUAME', 'kumasi'],
    'KS2' => ['192.168.31.6', 'MELCOM KUMASI ADIEBEBA', 'kumasi'],
    'KS4' => ['192.168.35.6', 'MELCOM KUMASI HENE', 'kumasi'],
    'KS7' => ['192.168.55.6', 'MELCOM KUMASI SANTASI', 'kumasi'],
    'KS8' => ['192.168.70.6', 'MELCOM KUMASI TAFO', 'kumasi'],
    'TM2' => ['192.168.89.6', 'MELCOM TEPA', 'kumasi'],

    // Central Region (5)
    'SD2' => ['192.168.24.6', 'SWEDRU STORE', 'central'],
    'CAP' => ['192.168.25.6', 'CAPE COAST STORE', 'central'],
    'ASF' => ['192.168.40.6', 'MELCOM ASSIN FOSU STORE', 'central'],
    'KA2' => ['192.168.42.6', 'KASOA', 'central'],
    'TMA' => ['192.168.48.6', 'MANKESSIM', 'central'],

    // Western & Western North Regions (4)
    'TKD' => ['192.168.17.6', 'TAKORADI STORE', 'western'],
    'TKW' => ['192.168.41.6', 'MELCOM TARKWA STORE', 'western'],
    'BIB' => ['192.168.57.6', 'MELCOM BIBIANI', 'western'],
    'SWO' => ['192.168.92.6', 'MELCOM SEFWI WIAWSO', 'western'],

    // Eastern Region (4)
    'KF2' => ['192.168.22.6', 'KOFORIDUA STORE - II', 'eastern'],
    'NKW' => ['192.168.33.6', 'NKAWKAW STORE', 'eastern'],
    'KFH' => ['192.168.74.6', 'KOFORIDUA-HOME', 'eastern'],
    'AKE' => ['192.168.80.6', 'MELCOM ASAMANKESE', 'eastern'],

    // Volta Region (3)
    'HOV' => ['192.168.7.6', 'HO STORE', 'volta'],
    'AF2' => ['192.168.26.6', 'AFLAO STORE', 'volta'],
    'HOE' => ['192.168.30.6', 'HOHOE STORE', 'volta'],

    // Bono & Bono East Regions (4)
    'SU2' => ['192.168.18.6', 'SUNYANI II STORE', 'bono'],
    'TC2' => ['192.168.71.6', 'TECHIMAN - NEW', 'bono'],
    'WNC' => ['192.168.93.6', 'MELCOM WENCHI', 'bono'],
    'BRE' => ['192.168.94.6', 'BEREKUM', 'bono'],

    // Northern Belt - Northern, Upper East & Upper West (3)
    'TML' => ['192.168.14.6', 'TAMALE STORE', 'northern'],
    'BOL' => ['192.168.28.6', 'NEW BOLGA', 'northern'],
    'CLC' => ['192.168.34.6', 'WA SHOP', 'northern'],
];
