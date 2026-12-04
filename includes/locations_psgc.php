<?php
/**
 * iCareDonate — Shared Philippine Standard Geographic Code (PSGC) Reference & Validation
 * includes/locations_psgc.php
 *
 * Locally maintained, versioned PSGC dataset covering NCR and major Philippine
 * cities/municipalities so all forms, APIs, and admin views share one authoritative
 * geographic validation and display layer without external API dependencies.
 */

declare(strict_types=1);

/**
 * Returns the locally maintained PSGC dataset keyed by canonical city/municipality name.
 *
 * @return array<string, array{
 *     psgc_code: string,
 *     name: string,
 *     aliases: string[],
 *     province: ?string,
 *     region: string,
 *     numbered_barangays?: array{min: int, max: int, prefix?: string},
 *     barangays: string[]
 * }>
 */
function icd_psgc_dataset(): array
{
    static $dataset = null;
    if ($dataset !== null) {
        return $dataset;
    }

    $dataset = [
        'Manila' => [
            'psgc_code' => '133900000',
            'name' => 'Manila',
            'aliases' => ['city of manila', 'manila city'],
            'province' => null,
            'region' => 'NCR',
            'numbered_barangays' => ['min' => 1, 'max' => 905],
            'barangays' => [
                'Binondo', 'Ermita', 'Intramuros', 'Malate', 'Paco', 'Pandacan',
                'Port Area', 'Quiapo', 'Sampaloc', 'San Andres', 'San Miguel',
                'San Nicolas', 'Santa Ana', 'Santa Cruz', 'Santa Mesa', 'Tondo',
            ],
        ],
        'Quezon City' => [
            'psgc_code' => '137404000',
            'name' => 'Quezon City',
            'aliases' => ['qc', 'quezon'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Alicia', 'Amihan', 'Apolonio Samson', 'Aurora', 'Baesa', 'Bagbag',
                'Bagong Lipunan ng Crame', 'Bagong Pag-asa', 'Bagong Silangan',
                'Bagumbayan', 'Bagumbuhay', 'Bahay Toro', 'Balingasa', 'Balong Bato',
                'Batasan Hills', 'Bayanihan', 'Blue Ridge A', 'Blue Ridge B',
                'Botocan', 'Bungad', 'Camp Aguinaldo', 'Capri', 'Central',
                'Claro', 'Commonwealth', 'Culiat', 'Damar', 'Damayan',
                'Damayang Lagi', 'Del Monte', 'Dioquino Zobel', 'Don Manuel',
                'Doña Imelda', 'Doña Josefa', 'Duyan-Duyan', 'E. Rodriguez',
                'East Kamias', 'Escopa I', 'Escopa II', 'Escopa III', 'Escopa IV',
                'Fairview', 'Greater Lagro', 'Gulod', 'Holy Spirit', 'Horseshoe',
                'Immaculate Concepcion', 'Kaligayahan', 'Kalusugan', 'Kamuning',
                'Katipunan', 'Kaunlaran', 'Kristong Hari', 'Krus na Ligas',
                'Laging Handa', 'Libis', 'Lourdes', 'Loyola Heights', 'Maharlika',
                'Malaya', 'Mangga', 'Manresa', 'Mariana', 'Mariblo', 'Marilag',
                'Masagana', 'Masambong', 'Matandang Balara', 'Milagrosa',
                'N.S. Amoranto', 'Nagkaisang Nayon', 'Nayong Kanluran',
                'New Era', 'North Fairview', 'Novaliches Proper', 'Obrero',
                'Old Capitol Site', 'Paang Bundok', 'Pag-ibig sa Nayon',
                'Paligsahan', 'Paltok', 'Pansol', 'Paraiso', 'Pasong Putik Proper',
                'Pasong Tamo', 'Payatas', 'Phil-Am', 'Pinagkaisahan', 'Pinyahan',
                'Project 6', 'Quirino 2-A', 'Quirino 2-B', 'Quirino 2-C',
                'Quirino 3-A', 'Ramon Magsaysay', 'Roxas', 'Sacred Heart',
                'Salvacion', 'San Agustin', 'San Antonio', 'San Bartolome',
                'San Isidro', 'San Isidro Labrador', 'San Jose', 'San Martin de Porres',
                'San Roque', 'San Vicente', 'Sangandaan', 'Santa Cruz',
                'Santa Lucia', 'Santa Monica', 'Santa Teresita', 'Santo Cristo',
                'Santo Domingo', 'Santo Niño', 'Santol', 'Sauyo', 'Sienna',
                'Sikatuna Village', 'Silangan', 'Socorro', 'South Triangle',
                'St. Ignatius', 'St. Peter', 'Tagumpay', 'Talayan', 'Talipapa',
                'Tandang Sora', 'Tatalon', 'Teachers Village East', 'Teachers Village West',
                'U.P. Campus', 'U.P. Village', 'Ugong Norte', 'Unang Sigaw',
                'Valencia', 'Vasra', 'Veterans Village', 'Villa Maria Clara',
                'West Kamias', 'West Triangle', 'White Plains',
            ],
        ],
        'Makati' => [
            'psgc_code' => '137602000',
            'name' => 'Makati',
            'aliases' => ['makati city', 'city of makati'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Bangkal', 'Bel-Air', 'Carmona', 'Cembo', 'Comembo',
                'Dasmariñas', 'East Rembo', 'Forbes Park', 'Guadalupe Nuevo',
                'Guadalupe Viejo', 'Kasilawan', 'La Paz', 'Magallanes',
                'Olympia', 'Palanan', 'Pembo', 'Pinagkaisahan', 'Pio del Pilar',
                'Pitogo', 'Poblacion', 'Post Proper Northside', 'Post Proper Southside',
                'Rizal', 'San Antonio', 'San Isidro', 'San Lorenzo', 'Santa Cruz',
                'Singkamas', 'South Cembo', 'Tejeros', 'Urdaneta', 'Valenzuela',
                'West Rembo',
            ],
        ],
        'Pasig' => [
            'psgc_code' => '137403000',
            'name' => 'Pasig',
            'aliases' => ['pasig city', 'city of pasig'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Bagong Ilog', 'Bagong Katipunan', 'Bambang', 'Buting',
                'Caniogan', 'Dela Paz', 'Kalawaan', 'Kapasigan', 'Kapitolyo',
                'Malinao', 'Manggahan', 'Maybunga', 'Oranbo', 'Palatiw',
                'Pinagbuhatan', 'Pineda', 'Rosario', 'Sagad', 'San Antonio',
                'San Joaquin', 'San Jose', 'San Miguel', 'San Nicolas',
                'Santa Cruz', 'Santa Lucia', 'Santa Rosa', 'Santo Tomas',
                'Santolan', 'Sumilang', 'Ugong',
            ],
        ],
        'Taguig' => [
            'psgc_code' => '137607000',
            'name' => 'Taguig',
            'aliases' => ['taguig city', 'city of taguig'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Bagumbayan', 'Bambang', 'Calzada', 'Central Bicutan',
                'Central Signal Village', 'Fort Bonifacio', 'Hagonoy', 'Ibayo-Tipas',
                'Katuparan', 'Ligid-Tipas', 'Lower Bicutan', 'Maharlika Village',
                'Napindan', 'New Lower Bicutan', 'North Daang Hari',
                'North Signal Village', 'Palingon', 'Pinagsama', 'San Miguel',
                'Santa Ana', 'South Daang Hari', 'South Signal Village',
                'Tanyag', 'Tuktukan', 'Upper Bicutan', 'Ususan', 'Wawa',
                'Western Bicutan',
            ],
        ],
        'Mandaluyong' => [
            'psgc_code' => '137401000',
            'name' => 'Mandaluyong',
            'aliases' => ['mandaluyong city', 'city of mandaluyong'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Addition Hills', 'Bagong Silang', 'Barangka Drive', 'Barangka Ibaba',
                'Barangka Ilaya', 'Barangka Itaas', 'Buayang Bato', 'Burol',
                'Daang Bakal', 'Hagdang Bato Itaas', 'Hagdang Bato Libis',
                'Harapin Ang Bukas', 'Highway Hills', 'Hulo', 'Mabini-J. Rizal',
                'Malamig', 'Mauway', 'Namayan', 'New Zañiga', 'Old Zañiga',
                'Pag-Asa', 'Plainview', 'Pleasant Hills', 'Poblacion', 'San Jose',
                'Vergara', 'Wack-Wack Greenhills',
            ],
        ],
        'Marikina' => [
            'psgc_code' => '137402000',
            'name' => 'Marikina',
            'aliases' => ['marikina city', 'city of marikina'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Barangka', 'Calumpang', 'Concepcion Dos', 'Concepcion Uno',
                'Fortune', 'Industrial Valley', 'Jesus de la Peña', 'Malanday',
                'Marikina Heights', 'Nangka', 'Parang', 'San Roque', 'Santa Elena',
                'Santo Niño', 'Tañong', 'Tumana',
            ],
        ],
        'San Juan' => [
            'psgc_code' => '137405000',
            'name' => 'San Juan',
            'aliases' => ['san juan city', 'city of san juan'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Addition Hills', 'Balong-Bato', 'Batis', 'Corazon de Jesus',
                'Ermitaño', 'Greenhills', 'Isabelita', 'Kabayanan', 'Little Baguio',
                'Maytunas', 'Onse', 'Pasadena', 'Pedro Cruz', 'Progreso', 'Rivera',
                'Salapan', 'San Perfecto', 'Santa Lucia', 'St. Joseph', 'Tibagan',
                'West Crame',
            ],
        ],
        'Caloocan' => [
            'psgc_code' => '137501000',
            'name' => 'Caloocan',
            'aliases' => ['caloocan city', 'city of caloocan'],
            'province' => null,
            'region' => 'NCR',
            'numbered_barangays' => ['min' => 1, 'max' => 188],
            'barangays' => [
                'Bagong Silang', 'Bagumbong', 'Camarin', 'Grace Park East',
                'Grace Park West', 'Kaybiga', 'Maypajo', 'Morning Breeze',
                'Sangandaan', 'Tala',
            ],
        ],
        'Pasay' => [
            'psgc_code' => '137605000',
            'name' => 'Pasay',
            'aliases' => ['pasay city', 'city of pasay'],
            'province' => null,
            'region' => 'NCR',
            'numbered_barangays' => ['min' => 1, 'max' => 201],
            'barangays' => [
                'Baclaran', 'Malibay', 'Maricaban', 'Newport City',
                'San Isidro', 'San Jose', 'San Rafael', 'San Roque',
                'Santa Clara', 'Villamor',
            ],
        ],
        'Parañaque' => [
            'psgc_code' => '137604000',
            'name' => 'Parañaque',
            'aliases' => ['paranaque', 'parañaque city', 'paranaque city', 'city of parañaque'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'B.F. Homes', 'Baclaran', 'Don Bosco', 'Don Galo', 'La Huerta',
                'Marcelo Green Village', 'Merville', 'Moonwalk', 'San Antonio',
                'San Dionisio', 'San Isidro', 'San Martin de Porres', 'Santo Niño',
                'Sun Valley', 'Tambo', 'Vitalez',
            ],
        ],
        'Las Piñas' => [
            'psgc_code' => '137601000',
            'name' => 'Las Piñas',
            'aliases' => ['las pinas', 'las piñas city', 'las pinas city', 'city of las piñas'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Almanza Dos', 'Almanza Uno', 'B.F. International Village',
                'Daniel Fajardo', 'Elias Aldana', 'Ilaya', 'Manuyo Dos',
                'Manuyo Uno', 'Pamplona Dos', 'Pamplona Tres', 'Pamplona Uno',
                'Pilar', 'Pulang Lupa Dos', 'Pulang Lupa Uno', 'Talon Dos',
                'Talon Kuatro', 'Talon Singko', 'Talon Tres', 'Talon Uno',
                'Zapote',
            ],
        ],
        'Muntinlupa' => [
            'psgc_code' => '137603000',
            'name' => 'Muntinlupa',
            'aliases' => ['muntinlupa city', 'city of muntinlupa'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Alabang', 'Ayala Alabang', 'Bayanan', 'Buli', 'Cupang',
                'New Alabang Village', 'Poblacion', 'Putatan', 'Sucat', 'Tunasan',
            ],
        ],
        'Valenzuela' => [
            'psgc_code' => '137504000',
            'name' => 'Valenzuela',
            'aliases' => ['valenzuela city', 'city of valenzuela'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Arkong Bato', 'Bagbaguin', 'Balangkas', 'Bignay', 'Bisig',
                'Canumay East', 'Canumay West', 'Coloong', 'Dalandanan',
                'Gen. T. de Leon', 'Isla', 'Karuhatan', 'Lawang Bato',
                'Lingunan', 'Mabolo', 'Malanday', 'Malinta', 'Mapulang Lupa',
                'Marulas', 'Maysan', 'Palasan', 'Parada', 'Pariancillo Villa',
                'Paso de Blas', 'Pasolo', 'Poblacion', 'Pulo', 'Punturin',
                'Rincon', 'Tagalag', 'Ugong', 'Viente Reales', 'Wawang Pulo',
            ],
        ],
        'Malabon' => [
            'psgc_code' => '137502000',
            'name' => 'Malabon',
            'aliases' => ['malabon city', 'city of malabon'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Acacia', 'Baritan', 'Bayan-Bayanan', 'Catmon', 'Concepcion',
                'Dampalit', 'Flores', 'Hulong Duhat', 'Ibaba', 'Longos',
                'Maysilo', 'Muzon', 'Niugan', 'Panghulo', 'Potrero',
                'San Agustin', 'Santolan', 'Tañong', 'Tinajeros', 'Tonsuya',
                'Tugatog',
            ],
        ],
        'Navotas' => [
            'psgc_code' => '137503000',
            'name' => 'Navotas',
            'aliases' => ['navotas city', 'city of navotas'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Bagumbayan North', 'Bagumbayan South', 'Bangculasi', 'Daanghari',
                'Navotas East', 'Navotas West', 'NBBS Dagat-Dagatan', 'NBBS Kaunlaran',
                'NBBS Proper', 'North Bay Boulevard North', 'San Jose',
                'San Rafael Village', 'San Roque', 'Sipac-Almacen', 'Tangos North',
                'Tangos South', 'Tanza 1', 'Tanza 2',
            ],
        ],
        'Pateros' => [
            'psgc_code' => '137606000',
            'name' => 'Pateros',
            'aliases' => ['municipality of pateros'],
            'province' => null,
            'region' => 'NCR',
            'barangays' => [
                'Aguho', 'Magtanggol', 'Martires del 96', 'Poblacion',
                'San Pedro', 'San Roque', 'Santa Ana', 'Santo Rosario-Kanluran',
                'Santo Rosario-Silangan', 'Tabacalera',
            ],
        ],
        'Antipolo' => [
            'psgc_code' => '045802000',
            'name' => 'Antipolo',
            'aliases' => ['antipolo city', 'city of antipolo'],
            'province' => 'Rizal',
            'region' => 'Region IV-A (CALABARZON)',
            'barangays' => [
                'Bagong Nayon', 'Beverly Hills', 'Calawis', 'Cupang', 'Dalig',
                'Dela Paz', 'Inarawan', 'Mambugan', 'Mayamot', 'Muntindilaw',
                'San Isidro', 'San Jose', 'San Juan', 'San Luis', 'San Roque',
                'Santa Cruz',
            ],
        ],
        'Bacoor' => [
            'psgc_code' => '042103000',
            'name' => 'Bacoor',
            'aliases' => ['bacoor city', 'city of bacoor'],
            'province' => 'Cavite',
            'region' => 'Region IV-A (CALABARZON)',
            'barangays' => [
                'Alima', 'Aniban I', 'Aniban II', 'Banalo', 'Bayanan',
                'Campo Santo', 'Daang Bukid', 'Digman', 'Dulong Bayan',
                'Habay I', 'Habay II', 'Kaingin', 'Ligas I', 'Ligas II',
                'Mabolo I', 'Maliksi I', 'Mambog I', 'Mambog II', 'Molino I',
                'Molino II', 'Molino III', 'Molino IV', 'Molino V', 'Molino VI',
                'Molino VII', 'Niog I', 'Niog II', 'Panapaan I', 'Queens Row Central',
                'Queens Row East', 'Queens Row West', 'Real I', 'Salinas I',
                'San Nicolas I', 'San Nicolas II', 'San Nicolas III', 'Sineguelasan',
                'Talaba I', 'Zapote I', 'Zapote II', 'Zapote III',
            ],
        ],
        'Dasmariñas' => [
            'psgc_code' => '042106000',
            'name' => 'Dasmariñas',
            'aliases' => ['dasmarinas', 'dasmariñas city', 'dasmarinas city'],
            'province' => 'Cavite',
            'region' => 'Region IV-A (CALABARZON)',
            'barangays' => [
                'Burol I', 'Burol II', 'Burol III', 'Datu Esmael', 'Emmanuel Bergado I',
                'Fatima I', 'Langkaan I', 'Langkaan II', 'Luzviminda I',
                'Paliparan I', 'Paliparan II', 'Paliparan III', 'Sabang',
                'Salawag', 'Salitran I', 'Salitran II', 'Sampaloc I', 'Sampaloc II',
                'San Agustin I', 'San Jose', 'San Luis I', 'Santa Cristina I',
                'Victoria Reyes', 'Zone I', 'Zone II', 'Zone III', 'Zone IV',
            ],
        ],
        'Cebu City' => [
            'psgc_code' => '072217000',
            'name' => 'Cebu City',
            'aliases' => ['cebu', 'city of cebu'],
            'province' => 'Cebu',
            'region' => 'Region VII (Central Visayas)',
            'barangays' => [
                'Apas', 'Banilad', 'Basak Pardo', 'Basak San Nicolas', 'Capitol Site',
                'Guadalupe', 'Kamputhaw', 'Kasambagan', 'Labangon', 'Lahug',
                'Mabolo', 'Pardo', 'Poblacion Pardo', 'Sambag I', 'Sambag II',
                'Talamban', 'Tisa',
            ],
        ],
        'Davao City' => [
            'psgc_code' => '112402000',
            'name' => 'Davao City',
            'aliases' => ['davao', 'city of davao'],
            'province' => 'Davao del Sur',
            'region' => 'Region XI (Davao Region)',
            'barangays' => [
                'Agdao', 'Buhangin', 'Bunawan', 'Calinan', 'Catalunan Grande',
                'Catalunan Pequeño', 'Ma-a', 'Matina Aplaya', 'Matina Crossing',
                'Mintal', 'Panacan', 'Poblacion District', 'Sasa', 'Talomo',
                'Toril', 'Tugbok',
            ],
        ],
    ];

    return $dataset;
}

/**
 * Normalizes a string for fuzzy geographic matching (case-insensitive, trims "Brgy."/"Barangay" or "City of").
 */
function icd_psgc_normalize_key(string $val): string
{
    $v = mb_strtolower(trim($val), 'UTF-8');
    $v = preg_replace('/\s+/', ' ', $v) ?? $v;
    return $v;
}

/**
 * Finds an official PSGC city/municipality entry by name or alias.
 *
 * @return ?array
 */
function icd_psgc_find_city(string $rawCity): ?array
{
    $needle = icd_psgc_normalize_key($rawCity);
    if ($needle === '' || preg_match('/^\d+$/', $needle)) {
        return null;
    }
    // Strip trailing ", Metro Manila" if legacy combined string was passed
    $needle = preg_replace('/,\s*(metro manila|ncr)$/i', '', $needle) ?? $needle;
    $needle = trim($needle);

    foreach (icd_psgc_dataset() as $entry) {
        if (icd_psgc_normalize_key($entry['name']) === $needle) {
            return $entry;
        }
        foreach ($entry['aliases'] as $alias) {
            if (icd_psgc_normalize_key($alias) === $needle) {
                return $entry;
            }
        }
    }
    return null;
}

/**
 * Validates a city + barangay pair against the official PSGC hierarchy.
 *
 * @return array{valid: bool, city: string, barangay: string, province: ?string, region: ?string, error: ?string, field: ?string}
 */
function icd_psgc_validate_location(string $rawCity, string $rawBarangay, string $rawProvince = '', bool $requireBarangay = true): array
{
    $cityInput = trim($rawCity);
    $brgyInput = trim($rawBarangay);

    if ($cityInput === '') {
        return [
            'valid' => false,
            'city' => '',
            'barangay' => $brgyInput,
            'province' => null,
            'region' => null,
            'error' => 'Please select an official Philippine city or municipality.',
            'field' => 'city',
        ];
    }

    if (preg_match('/^\d+$/', $cityInput)) {
        return [
            'valid' => false,
            'city' => $cityInput,
            'barangay' => $brgyInput,
            'province' => null,
            'region' => null,
            'error' => 'City/municipality cannot be an arbitrary number. Please select an official Philippine city or municipality.',
            'field' => 'city',
        ];
    }

    $cityEntry = icd_psgc_find_city($cityInput);
    if ($cityEntry === null) {
        return [
            'valid' => false,
            'city' => $cityInput,
            'barangay' => $brgyInput,
            'province' => null,
            'region' => null,
            'error' => 'Selected city/municipality is not in the official Philippine geographic directory.',
            'field' => 'city',
        ];
    }

    if ($rawProvince !== '' && $cityEntry['province'] !== null) {
        if (icd_psgc_normalize_key($rawProvince) !== icd_psgc_normalize_key($cityEntry['province'])) {
            return [
                'valid' => false,
                'city' => $cityEntry['name'],
                'barangay' => $brgyInput,
                'province' => $cityEntry['province'],
                'region' => $cityEntry['region'],
                'error' => "{$cityEntry['name']} belongs to {$cityEntry['province']}, not {$rawProvince}.",
                'field' => 'province',
            ];
        }
    }

    if ($brgyInput === '') {
        if ($requireBarangay) {
            return [
                'valid' => false,
                'city' => $cityEntry['name'],
                'barangay' => '',
                'province' => $cityEntry['province'],
                'region' => $cityEntry['region'],
                'error' => 'Please select an official barangay for ' . $cityEntry['name'] . '.',
                'field' => 'barangay',
            ];
        }
        return [
            'valid' => true,
            'city' => $cityEntry['name'],
            'barangay' => '',
            'province' => $cityEntry['province'],
            'region' => $cityEntry['region'],
            'error' => null,
            'field' => null,
        ];
    }

    // Strip optional "Brgy." / "Barangay" prefix for matching
    $brgyNorm = icd_psgc_normalize_key($brgyInput);
    $brgyBare = preg_replace('/^(barangay|brgy\.?)\s+/i', '', $brgyNorm) ?? $brgyNorm;
    $brgyBare = trim($brgyBare);

    // 1. Check numbered barangays if supported by the city (e.g. Manila 1-905, Caloocan 1-188, Pasay 1-201)
    if (!empty($cityEntry['numbered_barangays']) && preg_match('/^\d{1,3}$/', $brgyBare)) {
        $num = (int)$brgyBare;
        $min = (int)$cityEntry['numbered_barangays']['min'];
        $max = (int)$cityEntry['numbered_barangays']['max'];
        if ($num >= $min && $num <= $max) {
            return [
                'valid' => true,
                'city' => $cityEntry['name'],
                'barangay' => 'Barangay ' . $num,
                'province' => $cityEntry['province'],
                'region' => $cityEntry['region'],
                'error' => null,
                'field' => null,
            ];
        }
    }

    // 2. Check named barangays in the selected city
    foreach ($cityEntry['barangays'] as $officialBrgy) {
        $offNorm = icd_psgc_normalize_key($officialBrgy);
        if ($offNorm === $brgyNorm || $offNorm === $brgyBare) {
            return [
                'valid' => true,
                'city' => $cityEntry['name'],
                'barangay' => $officialBrgy,
                'province' => $cityEntry['province'],
                'region' => $cityEntry['region'],
                'error' => null,
                'field' => null,
            ];
        }
    }

    return [
        'valid' => false,
        'city' => $cityEntry['name'],
        'barangay' => $brgyInput,
        'province' => $cityEntry['province'],
        'region' => $cityEntry['region'],
        'error' => "Barangay \"{$brgyInput}\" does not match an official barangay under {$cityEntry['name']}.",
        'field' => 'barangay',
    ];
}

/**
 * Formats a consistent, human-readable location string across APIs.
 */
function icd_psgc_format_display(?string $barangay, ?string $city, ?string $province = null, ?string $locality = null): string
{
    $parts = [];
    $loc = trim((string)$locality);
    $brgy = trim((string)$barangay);
    $cty = trim((string)$city);
    $prov = trim((string)$province);

    if ($loc !== '') $parts[] = $loc;
    if ($brgy !== '') $parts[] = $brgy;
    if ($cty !== '') $parts[] = $cty;
    if ($prov !== '' && strcasecmp($prov, 'Metro Manila') !== 0) {
        $parts[] = $prov;
    }

    return !empty($parts) ? implode(', ', $parts) : 'Metro Manila';
}
