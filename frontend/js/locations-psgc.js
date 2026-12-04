/**
 * iCareDonate — Shared Philippine Standard Geographic Code (PSGC) Reference & Custom Dropdown
 * frontend/js/locations-psgc.js
 */
(function (global) {
  'use strict';

  const PSGC_DATA = {
    'Manila': {
      psgc: '133900000', province: null, region: 'NCR', numbered: { min: 1, max: 905 },
      aliases: ['city of manila', 'manila city'],
      barangays: ['Binondo', 'Ermita', 'Intramuros', 'Malate', 'Paco', 'Pandacan', 'Port Area', 'Quiapo', 'Sampaloc', 'San Andres', 'San Miguel', 'San Nicolas', 'Santa Ana', 'Santa Cruz', 'Santa Mesa', 'Tondo']
    },
    'Quezon City': {
      psgc: '137404000', province: null, region: 'NCR',
      aliases: ['qc', 'quezon'],
      barangays: ['Alicia', 'Amihan', 'Apolonio Samson', 'Aurora', 'Baesa', 'Bagbag', 'Bagong Lipunan ng Crame', 'Bagong Pag-asa', 'Bagong Silangan', 'Bagumbayan', 'Bagumbuhay', 'Bahay Toro', 'Balingasa', 'Balong Bato', 'Batasan Hills', 'Bayanihan', 'Blue Ridge A', 'Blue Ridge B', 'Botocan', 'Bungad', 'Camp Aguinaldo', 'Capri', 'Central', 'Claro', 'Commonwealth', 'Culiat', 'Damar', 'Damayan', 'Damayang Lagi', 'Del Monte', 'Dioquino Zobel', 'Don Manuel', 'Doña Imelda', 'Doña Josefa', 'Duyan-Duyan', 'E. Rodriguez', 'East Kamias', 'Escopa I', 'Escopa II', 'Escopa III', 'Escopa IV', 'Fairview', 'Greater Lagro', 'Gulod', 'Holy Spirit', 'Horseshoe', 'Immaculate Concepcion', 'Kaligayahan', 'Kalusugan', 'Kamuning', 'Katipunan', 'Kaunlaran', 'Kristong Hari', 'Krus na Ligas', 'Laging Handa', 'Libis', 'Lourdes', 'Loyola Heights', 'Maharlika', 'Malaya', 'Mangga', 'Manresa', 'Mariana', 'Mariblo', 'Marilag', 'Masagana', 'Masambong', 'Matandang Balara', 'Milagrosa', 'N.S. Amoranto', 'Nagkaisang Nayon', 'Nayong Kanluran', 'New Era', 'North Fairview', 'Novaliches Proper', 'Obrero', 'Old Capitol Site', 'Paang Bundok', 'Pag-ibig sa Nayon', 'Paligsahan', 'Paltok', 'Pansol', 'Paraiso', 'Pasong Putik Proper', 'Pasong Tamo', 'Payatas', 'Phil-Am', 'Pinagkaisahan', 'Pinyahan', 'Project 6', 'Quirino 2-A', 'Quirino 2-B', 'Quirino 2-C', 'Quirino 3-A', 'Ramon Magsaysay', 'Roxas', 'Sacred Heart', 'Salvacion', 'San Agustin', 'San Antonio', 'San Bartolome', 'San Isidro', 'San Isidro Labrador', 'San Jose', 'San Martin de Porres', 'San Roque', 'San Vicente', 'Sangandaan', 'Santa Cruz', 'Santa Lucia', 'Santa Monica', 'Santa Teresita', 'Santo Cristo', 'Santo Domingo', 'Santo Niño', 'Santol', 'Sauyo', 'Sienna', 'Sikatuna Village', 'Silangan', 'Socorro', 'South Triangle', 'St. Ignatius', 'St. Peter', 'Tagumpay', 'Talayan', 'Talipapa', 'Tandang Sora', 'Tatalon', 'Teachers Village East', 'Teachers Village West', 'U.P. Campus', 'U.P. Village', 'Ugong Norte', 'Unang Sigaw', 'Valencia', 'Vasra', 'Veterans Village', 'Villa Maria Clara', 'West Kamias', 'West Triangle', 'White Plains']
    },
    'Makati': {
      psgc: '137602000', province: null, region: 'NCR',
      aliases: ['makati city', 'city of makati'],
      barangays: ['Bangkal', 'Bel-Air', 'Carmona', 'Cembo', 'Comembo', 'Dasmariñas', 'East Rembo', 'Forbes Park', 'Guadalupe Nuevo', 'Guadalupe Viejo', 'Kasilawan', 'La Paz', 'Magallanes', 'Olympia', 'Palanan', 'Pembo', 'Pinagkaisahan', 'Pio del Pilar', 'Pitogo', 'Poblacion', 'Post Proper Northside', 'Post Proper Southside', 'Rizal', 'San Antonio', 'San Isidro', 'San Lorenzo', 'Santa Cruz', 'Singkamas', 'South Cembo', 'Tejeros', 'Urdaneta', 'Valenzuela', 'West Rembo']
    },
    'Pasig': {
      psgc: '137403000', province: null, region: 'NCR',
      aliases: ['pasig city', 'city of pasig'],
      barangays: ['Bagong Ilog', 'Bagong Katipunan', 'Bambang', 'Buting', 'Caniogan', 'Dela Paz', 'Kalawaan', 'Kapasigan', 'Kapitolyo', 'Malinao', 'Manggahan', 'Maybunga', 'Oranbo', 'Palatiw', 'Pinagbuhatan', 'Pineda', 'Rosario', 'Sagad', 'San Antonio', 'San Joaquin', 'San Jose', 'San Miguel', 'San Nicolas', 'Santa Cruz', 'Santa Lucia', 'Santa Rosa', 'Santo Tomas', 'Santolan', 'Sumilang', 'Ugong']
    },
    'Taguig': {
      psgc: '137607000', province: null, region: 'NCR',
      aliases: ['taguig city', 'city of taguig'],
      barangays: ['Bagumbayan', 'Bambang', 'Calzada', 'Central Bicutan', 'Central Signal Village', 'Fort Bonifacio', 'Hagonoy', 'Ibayo-Tipas', 'Katuparan', 'Ligid-Tipas', 'Lower Bicutan', 'Maharlika Village', 'Napindan', 'New Lower Bicutan', 'North Daang Hari', 'North Signal Village', 'Palingon', 'Pinagsama', 'San Miguel', 'Santa Ana', 'South Daang Hari', 'South Signal Village', 'Tanyag', 'Tuktukan', 'Upper Bicutan', 'Ususan', 'Wawa', 'Western Bicutan']
    },
    'Mandaluyong': {
      psgc: '137401000', province: null, region: 'NCR',
      aliases: ['mandaluyong city', 'city of mandaluyong'],
      barangays: ['Addition Hills', 'Bagong Silang', 'Barangka Drive', 'Barangka Ibaba', 'Barangka Ilaya', 'Barangka Itaas', 'Buayang Bato', 'Burol', 'Daang Bakal', 'Hagdang Bato Itaas', 'Hagdang Bato Libis', 'Harapin Ang Bukas', 'Highway Hills', 'Hulo', 'Mabini-J. Rizal', 'Malamig', 'Mauway', 'Namayan', 'New Zañiga', 'Old Zañiga', 'Pag-Asa', 'Plainview', 'Pleasant Hills', 'Poblacion', 'San Jose', 'Vergara', 'Wack-Wack Greenhills']
    },
    'Marikina': {
      psgc: '137402000', province: null, region: 'NCR',
      aliases: ['marikina city', 'city of marikina'],
      barangays: ['Barangka', 'Calumpang', 'Concepcion Dos', 'Concepcion Uno', 'Fortune', 'Industrial Valley', 'Jesus de la Peña', 'Malanday', 'Marikina Heights', 'Nangka', 'Parang', 'San Roque', 'Santa Elena', 'Santo Niño', 'Tañong', 'Tumana']
    },
    'San Juan': {
      psgc: '137405000', province: null, region: 'NCR',
      aliases: ['san juan city', 'city of san juan'],
      barangays: ['Addition Hills', 'Balong-Bato', 'Batis', 'Corazon de Jesus', 'Ermitaño', 'Greenhills', 'Isabelita', 'Kabayanan', 'Little Baguio', 'Maytunas', 'Onse', 'Pasadena', 'Pedro Cruz', 'Progreso', 'Rivera', 'Salapan', 'San Perfecto', 'Santa Lucia', 'St. Joseph', 'Tibagan', 'West Crame']
    },
    'Caloocan': {
      psgc: '137501000', province: null, region: 'NCR', numbered: { min: 1, max: 188 },
      aliases: ['caloocan city', 'city of caloocan'],
      barangays: ['Bagong Silang', 'Bagumbong', 'Camarin', 'Grace Park East', 'Grace Park West', 'Kaybiga', 'Maypajo', 'Morning Breeze', 'Sangandaan', 'Tala']
    },
    'Pasay': {
      psgc: '137605000', province: null, region: 'NCR', numbered: { min: 1, max: 201 },
      aliases: ['pasay city', 'city of pasay'],
      barangays: ['Baclaran', 'Malibay', 'Maricaban', 'Newport City', 'San Isidro', 'San Jose', 'San Rafael', 'San Roque', 'Santa Clara', 'Villamor']
    },
    'Parañaque': {
      psgc: '137604000', province: null, region: 'NCR',
      aliases: ['paranaque', 'parañaque city', 'paranaque city', 'city of parañaque'],
      barangays: ['B.F. Homes', 'Baclaran', 'Don Bosco', 'Don Galo', 'La Huerta', 'Marcelo Green Village', 'Merville', 'Moonwalk', 'San Antonio', 'San Dionisio', 'San Isidro', 'San Martin de Porres', 'Santo Niño', 'Sun Valley', 'Tambo', 'Vitalez']
    },
    'Las Piñas': {
      psgc: '137601000', province: null, region: 'NCR',
      aliases: ['las pinas', 'las piñas city', 'las pinas city', 'city of las piñas'],
      barangays: ['Almanza Dos', 'Almanza Uno', 'B.F. International Village', 'Daniel Fajardo', 'Elias Aldana', 'Ilaya', 'Manuyo Dos', 'Manuyo Uno', 'Pamplona Dos', 'Pamplona Tres', 'Pamplona Uno', 'Pilar', 'Pulang Lupa Dos', 'Pulang Lupa Uno', 'Talon Dos', 'Talon Kuatro', 'Talon Singko', 'Talon Tres', 'Talon Uno', 'Zapote']
    },
    'Muntinlupa': {
      psgc: '137603000', province: null, region: 'NCR',
      aliases: ['muntinlupa city', 'city of muntinlupa'],
      barangays: ['Alabang', 'Ayala Alabang', 'Bayanan', 'Buli', 'Cupang', 'New Alabang Village', 'Poblacion', 'Putatan', 'Sucat', 'Tunasan']
    },
    'Valenzuela': {
      psgc: '137504000', province: null, region: 'NCR',
      aliases: ['valenzuela city', 'city of valenzuela'],
      barangays: ['Arkong Bato', 'Bagbaguin', 'Balangkas', 'Bignay', 'Bisig', 'Canumay East', 'Canumay West', 'Coloong', 'Dalandanan', 'Gen. T. de Leon', 'Isla', 'Karuhatan', 'Lawang Bato', 'Lingunan', 'Mabolo', 'Malanday', 'Malinta', 'Mapulang Lupa', 'Marulas', 'Maysan', 'Palasan', 'Parada', 'Pariancillo Villa', 'Paso de Blas', 'Pasolo', 'Poblacion', 'Pulo', 'Punturin', 'Rincon', 'Tagalag', 'Ugong', 'Viente Reales', 'Wawang Pulo']
    },
    'Malabon': {
      psgc: '137502000', province: null, region: 'NCR',
      aliases: ['malabon city', 'city of malabon'],
      barangays: ['Acacia', 'Baritan', 'Bayan-Bayanan', 'Catmon', 'Concepcion', 'Dampalit', 'Flores', 'Hulong Duhat', 'Ibaba', 'Longos', 'Maysilo', 'Muzon', 'Niugan', 'Panghulo', 'Potrero', 'San Agustin', 'Santolan', 'Tañong', 'Tinajeros', 'Tonsuya', 'Tugatog']
    },
    'Navotas': {
      psgc: '137503000', province: null, region: 'NCR',
      aliases: ['navotas city', 'city of navotas'],
      barangays: ['Bagumbayan North', 'Bagumbayan South', 'Bangculasi', 'Daanghari', 'Navotas East', 'Navotas West', 'NBBS Dagat-Dagatan', 'NBBS Kaunlaran', 'NBBS Proper', 'North Bay Boulevard North', 'San Jose', 'San Rafael Village', 'San Roque', 'Sipac-Almacen', 'Tangos North', 'Tangos South', 'Tanza 1', 'Tanza 2']
    },
    'Pateros': {
      psgc: '137606000', province: null, region: 'NCR',
      aliases: ['municipality of pateros'],
      barangays: ['Aguho', 'Magtanggol', 'Martires del 96', 'Poblacion', 'San Pedro', 'San Roque', 'Santa Ana', 'Santo Rosario-Kanluran', 'Santo Rosario-Silangan', 'Tabacalera']
    },
    'Antipolo': {
      psgc: '045802000', province: 'Rizal', region: 'Region IV-A (CALABARZON)',
      aliases: ['antipolo city', 'city of antipolo'],
      barangays: ['Bagong Nayon', 'Beverly Hills', 'Calawis', 'Cupang', 'Dalig', 'Dela Paz', 'Inarawan', 'Mambugan', 'Mayamot', 'Muntindilaw', 'San Isidro', 'San Jose', 'San Juan', 'San Luis', 'San Roque', 'Santa Cruz']
    },
    'Bacoor': {
      psgc: '042103000', province: 'Cavite', region: 'Region IV-A (CALABARZON)',
      aliases: ['bacoor city', 'city of bacoor'],
      barangays: ['Alima', 'Aniban I', 'Aniban II', 'Banalo', 'Bayanan', 'Campo Santo', 'Daang Bukid', 'Digman', 'Dulong Bayan', 'Habay I', 'Habay II', 'Kaingin', 'Ligas I', 'Ligas II', 'Mabolo I', 'Maliksi I', 'Mambog I', 'Mambog II', 'Molino I', 'Molino II', 'Molino III', 'Molino IV', 'Molino V', 'Molino VI', 'Molino VII', 'Niog I', 'Niog II', 'Panapaan I', 'Queens Row Central', 'Queens Row East', 'Queens Row West', 'Real I', 'Salinas I', 'San Nicolas I', 'San Nicolas II', 'San Nicolas III', 'Sineguelasan', 'Talaba I', 'Zapote I', 'Zapote II', 'Zapote III']
    },
    'Dasmariñas': {
      psgc: '042106000', province: 'Cavite', region: 'Region IV-A (CALABARZON)',
      aliases: ['dasmarinas', 'dasmariñas city', 'dasmarinas city'],
      barangays: ['Burol I', 'Burol II', 'Burol III', 'Datu Esmael', 'Emmanuel Bergado I', 'Fatima I', 'Langkaan I', 'Langkaan II', 'Luzviminda I', 'Paliparan I', 'Paliparan II', 'Paliparan III', 'Sabang', 'Salawag', 'Salitran I', 'Salitran II', 'Sampaloc I', 'Sampaloc II', 'San Agustin I', 'San Jose', 'San Luis I', 'Santa Cristina I', 'Victoria Reyes', 'Zone I', 'Zone II', 'Zone III', 'Zone IV']
    },
    'Cebu City': {
      psgc: '072217000', province: 'Cebu', region: 'Region VII (Central Visayas)',
      aliases: ['cebu', 'city of cebu'],
      barangays: ['Apas', 'Banilad', 'Basak Pardo', 'Basak San Nicolas', 'Capitol Site', 'Guadalupe', 'Kamputhaw', 'Kasambagan', 'Labangon', 'Lahug', 'Mabolo', 'Pardo', 'Poblacion Pardo', 'Sambag I', 'Sambag II', 'Talamban', 'Tisa']
    },
    'Davao City': {
      psgc: '112402000', province: 'Davao del Sur', region: 'Region XI (Davao Region)',
      aliases: ['davao', 'city of davao'],
      barangays: ['Agdao', 'Buhangin', 'Bunawan', 'Calinan', 'Catalunan Grande', 'Catalunan Pequeño', 'Ma-a', 'Matina Aplaya', 'Matina Crossing', 'Mintal', 'Panacan', 'Poblacion District', 'Sasa', 'Talomo', 'Toril', 'Tugbok']
    }
  };

  function norm(val) {
    return String(val || '').trim().toLowerCase().replace(/\s+/g, ' ');
  }

  function findCity(rawCity) {
    let needle = norm(rawCity);
    if (!needle || /^\d+$/.test(needle)) return null;
    needle = needle.replace(/,\s*(metro manila|ncr)$/i, '').trim();
    for (const [name, entry] of Object.entries(PSGC_DATA)) {
      if (norm(name) === needle) return { name, ...entry };
      if ((entry.aliases || []).some(a => norm(a) === needle)) return { name, ...entry };
    }
    return null;
  }

  function validateCity(rawCity) {
    const trimmed = String(rawCity || '').trim();
    if (!trimmed) return { valid: false, message: 'Please select an official Philippine city or municipality.' };
    if (/^\d+$/.test(trimmed)) return { valid: false, message: 'City/municipality cannot be a number. Select an official city or municipality.' };
    const found = findCity(trimmed);
    if (!found) return { valid: false, message: 'Please select a valid city or municipality from the official Philippine directory.' };
    return { valid: true, city: found.name, entry: found };
  }

  function validateBarangay(rawCity, rawBarangay, required = true) {
    const brgy = String(rawBarangay || '').trim();
    if (!brgy) {
      return required
        ? { valid: false, message: 'Please select an official barangay for the chosen city/municipality.' }
        : { valid: true, barangay: '' };
    }
    const cityRes = validateCity(rawCity);
    if (!cityRes.valid) {
      return { valid: false, message: 'Please select a valid city/municipality first.' };
    }
    const entry = cityRes.entry;
    const brgyNorm = norm(brgy);
    const brgyBare = brgyNorm.replace(/^(barangay|brgy\.?)\s+/i, '').trim();

    if (entry.numbered && /^\d{1,3}$/.test(brgyBare)) {
      const n = Number(brgyBare);
      if (n >= entry.numbered.min && n <= entry.numbered.max) {
        return { valid: true, barangay: 'Barangay ' + n };
      }
    }

    const match = (entry.barangays || []).find(b => {
      const bNorm = norm(b);
      return bNorm === brgyNorm || bNorm === brgyBare;
    });
    if (match) return { valid: true, barangay: match };

    return { valid: false, message: `Barangay "${brgy}" is not listed under ${entry.name}.` };
  }

  function formatLocation({ barangay, city, province, locality } = {}) {
    const parts = [locality, barangay, city, (province && norm(province) !== 'metro manila') ? province : '']
      .map(s => String(s || '').trim())
      .filter(Boolean);
    return parts.length ? parts.join(', ') : 'Metro Manila';
  }

  /**
   * Turns a plain <input> into a website-controlled searchable PSGC dropdown,
   * eliminating native browser datalist/autofill popups and modal clipping.
   */
  function createSearchableDropdown(input, options = {}) {
    if (!input || input.dataset.icdLocInit === '1') return null;
    input.dataset.icdLocInit = '1';

    // Suppress native browser autofill & datalist popups
    input.removeAttribute('list');
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    input.classList.add('icd-loc-input');

    const wrap = document.createElement('div');
    wrap.className = 'icd-loc-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const searchIcon = document.createElement('span');
    searchIcon.className = 'icd-loc-icon-search';
    searchIcon.setAttribute('aria-hidden', 'true');
    searchIcon.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';
    wrap.appendChild(searchIcon);

    const controls = document.createElement('div');
    controls.className = 'icd-loc-controls';

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'icd-loc-clear';
    clearBtn.setAttribute('aria-label', 'Clear selection');
    clearBtn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
    clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none';

    const toggleBtn = document.createElement('button');
    toggleBtn.type = 'button';
    toggleBtn.className = 'icd-loc-toggle';
    toggleBtn.setAttribute('aria-label', 'Toggle options');
    toggleBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>';

    controls.appendChild(clearBtn);
    controls.appendChild(toggleBtn);
    wrap.appendChild(controls);

    const menu = document.createElement('div');
    menu.className = 'icd-loc-menu';
    menu.setAttribute('role', 'listbox');
    menu.style.display = 'none';
    document.body.appendChild(menu);

    let items = [];
    let filtered = [];
    let activeIndex = -1;
    let isOpen = false;

    function positionMenu() {
      const rect = input.getBoundingClientRect();
      const spaceBelow = window.innerHeight - rect.bottom;
      const openAbove = spaceBelow < 220 && rect.top > spaceBelow;
      menu.style.left = rect.left + 'px';
      menu.style.width = rect.width + 'px';
      if (openAbove) {
        menu.style.top = 'auto';
        menu.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
      } else {
        menu.style.bottom = 'auto';
        menu.style.top = (rect.bottom + 4) + 'px';
      }
    }

    function renderOptions(query) {
      const q = norm(query);
      const source = typeof options.getItems === 'function' ? options.getItems(q) : items;
      filtered = q
        ? source.filter(it => norm(it.label).includes(q) || norm(it.meta || '').includes(q))
        : source.slice(0, 120);

      activeIndex = -1;
      menu.innerHTML = '';

      if (filtered.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'icd-loc-empty';
        empty.textContent = options.emptyText || 'No matching location found.';
        menu.appendChild(empty);
        return;
      }

      const curNorm = norm(input.value);
      filtered.slice(0, 80).forEach((it, idx) => {
        const opt = document.createElement('div');
        opt.className = 'icd-loc-option' + (norm(it.value) === curNorm ? ' is-selected' : '');
        opt.setAttribute('role', 'option');
        opt.dataset.idx = String(idx);

        const lbl = document.createElement('span');
        lbl.textContent = it.label;
        opt.appendChild(lbl);

        if (it.meta) {
          const meta = document.createElement('span');
          meta.className = 'icd-loc-option__meta';
          meta.textContent = it.meta;
          opt.appendChild(meta);
        }

        opt.addEventListener('mousedown', function (e) {
          e.preventDefault();
          selectItem(it);
        });
        menu.appendChild(opt);
      });
    }

    function selectItem(it) {
      input.value = it.value;
      clearBtn.style.display = 'inline-flex';
      closeMenu();
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      if (typeof options.onSelect === 'function') options.onSelect(it);
    }

    function openMenu(showAll = false) {
      renderOptions(showAll ? '' : input.value);
      positionMenu();
      menu.style.display = 'block';
      requestAnimationFrame(() => menu.classList.add('is-open'));
      input.setAttribute('aria-expanded', 'true');
      isOpen = true;
    }

    function closeMenu() {
      if (!isOpen) return;
      menu.classList.remove('is-open');
      menu.style.display = 'none';
      input.setAttribute('aria-expanded', 'false');
      isOpen = false;
    }

    function highlightActive() {
      const opts = menu.querySelectorAll('.icd-loc-option');
      opts.forEach((el, idx) => {
        el.classList.toggle('is-active', idx === activeIndex);
        if (idx === activeIndex) el.scrollIntoView({ block: 'nearest' });
      });
    }

    input.addEventListener('focus', () => openMenu(true));
    input.addEventListener('click', () => openMenu(true));
    input.addEventListener('input', () => {
      clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none';
      openMenu(false);
    });
    input.addEventListener('keydown', (e) => {
      if (!isOpen && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
        e.preventDefault();
        openMenu(true);
        return;
      }
      if (!isOpen) return;
      const max = Math.min(filtered.length, 80) - 1;
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        activeIndex = activeIndex < max ? activeIndex + 1 : 0;
        highlightActive();
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        activeIndex = activeIndex > 0 ? activeIndex - 1 : max;
        highlightActive();
      } else if (e.key === 'Enter' && activeIndex >= 0 && filtered[activeIndex]) {
        e.preventDefault();
        selectItem(filtered[activeIndex]);
      } else if (e.key === 'Escape') {
        closeMenu();
      }
    });

    clearBtn.addEventListener('click', () => {
      input.value = '';
      clearBtn.style.display = 'none';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      input.focus();
      openMenu(true);
    });

    toggleBtn.addEventListener('click', () => {
      if (isOpen) closeMenu();
      else {
        input.focus();
        openMenu(true);
      }
    });

    document.addEventListener('click', (e) => {
      if (!wrap.contains(e.target) && !menu.contains(e.target)) closeMenu();
    });
    window.addEventListener('resize', () => { if (isOpen) positionMenu(); });
    window.addEventListener('scroll', () => { if (isOpen) positionMenu(); }, true);

    return {
      setItems(newItems) { items = newItems || []; },
      refresh() { if (isOpen) openMenu(false); },
      updateClear() { clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none'; }
    };
  }

  function populateCitySelect(cityEl, selectedCity) {
    if (!cityEl || cityEl.tagName !== 'SELECT') return;
    const prev = selectedCity !== undefined ? selectedCity : cityEl.value;
    const matched = findCity(prev);
    const cityNames = Object.keys(PSGC_DATA).sort((a, b) => a.localeCompare(b));
    cityEl.innerHTML = '<option value="">Select City / Municipality</option>';
    cityNames.forEach(name => {
      const opt = document.createElement('option');
      opt.value = name;
      opt.textContent = name;
      cityEl.appendChild(opt);
    });
    cityEl.value = matched ? matched.name : '';
  }

  function populateBarangaySelect(cityEl, barangayEl, clearSelection) {
    if (!cityEl || !barangayEl || barangayEl.tagName !== 'SELECT') return;
    const prev = clearSelection ? '' : barangayEl.value;
    const cityMatch = findCity(cityEl.value);

    if (!cityMatch) {
      barangayEl.innerHTML = '<option value="">Select a city first</option>';
      barangayEl.value = '';
      barangayEl.disabled = true;
      return;
    }

    barangayEl.disabled = false;
    barangayEl.innerHTML = '<option value="">Select Barangay</option>';

    (cityMatch.barangays || []).forEach(b => {
      const opt = document.createElement('option');
      opt.value = b;
      opt.textContent = b;
      barangayEl.appendChild(opt);
    });

    if (cityMatch.numbered && cityMatch.numbered.max >= cityMatch.numbered.min) {
      const grp = document.createElement('optgroup');
      grp.label = 'Numbered Barangays';
      for (let n = cityMatch.numbered.min; n <= cityMatch.numbered.max; n++) {
        const opt = document.createElement('option');
        opt.value = 'Barangay ' + n;
        opt.textContent = 'Barangay ' + n;
        grp.appendChild(opt);
      }
      barangayEl.appendChild(grp);
    }

    if (!clearSelection && prev) {
      const check = validateBarangay(cityMatch.name, prev, true);
      barangayEl.value = check.valid ? check.barangay : '';
    } else {
      barangayEl.value = '';
    }
  }

  function setLocationPair(cityEl, barangayEl, rawCity, rawBarangay) {
    if (!cityEl || !barangayEl) return;
    const cityCheck = validateCity(rawCity);
    const canonicalCity = cityCheck.valid ? cityCheck.city : '';
    if (cityEl.tagName === 'SELECT') {
      if (cityEl.options.length <= 1) {
        populateCitySelect(cityEl, canonicalCity);
      } else {
        cityEl.value = canonicalCity;
      }
    } else {
      cityEl.value = canonicalCity;
    }

    if (barangayEl.tagName === 'SELECT') {
      populateBarangaySelect(cityEl, barangayEl, false);
      if (canonicalCity && rawBarangay) {
        const brgyCheck = validateBarangay(canonicalCity, rawBarangay, true);
        barangayEl.value = brgyCheck.valid ? brgyCheck.barangay : '';
      } else {
        barangayEl.value = '';
      }
    } else if (canonicalCity && rawBarangay) {
      const brgyCheck = validateBarangay(canonicalCity, rawBarangay, true);
      barangayEl.value = brgyCheck.valid ? brgyCheck.barangay : '';
    } else {
      barangayEl.value = '';
    }
  }

  function attachLocationPair(cityEl, barangayEl) {
    if (!cityEl || !barangayEl) return;

    if (cityEl.tagName === 'SELECT' && barangayEl.tagName === 'SELECT') {
      if (cityEl.dataset.icdLocPairInit === '1') return;
      cityEl.dataset.icdLocPairInit = '1';

      const initialCity = cityEl.value;
      const initialBrgy = barangayEl.value;
      populateCitySelect(cityEl, initialCity);
      populateBarangaySelect(cityEl, barangayEl, false);
      if (initialCity && initialBrgy) {
        const brgyCheck = validateBarangay(cityEl.value, initialBrgy, true);
        barangayEl.value = brgyCheck.valid ? brgyCheck.barangay : '';
      }

      cityEl.addEventListener('change', () => {
        populateBarangaySelect(cityEl, barangayEl, true);
        barangayEl.dispatchEvent(new Event('change', { bubbles: true }));
      });
      return;
    }

    const cityItems = Object.entries(PSGC_DATA)
      .sort((a, b) => a[0].localeCompare(b[0]))
      .map(([name, info]) => ({
        value: name,
        label: name,
        meta: info.province ? `${info.province}` : info.region
      }));

    const cityDropdown = cityEl.tagName === 'INPUT'
      ? createSearchableDropdown(cityEl, {
          getItems: () => cityItems,
          emptyText: 'No matching Philippine city or municipality.',
          onSelect: () => syncBarangays(true)
        })
      : null;

    const brgyDropdown = barangayEl.tagName === 'INPUT'
      ? createSearchableDropdown(barangayEl, {
          emptyText: 'Select a valid city first, or no matching barangay.',
          getItems: (q) => {
            const cityMatch = findCity(cityEl.value);
            if (!cityMatch) return [];
            const list = (cityMatch.barangays || []).map(b => ({
              value: b,
              label: b,
              meta: cityMatch.name
            }));
            // Support numbered barangays (Manila 1-905, Caloocan 1-188, Pasay 1-201)
            if (cityMatch.numbered) {
              const bare = q.replace(/^(barangay|brgy\.?)\s+/i, '').trim();
              if (/^\d{1,3}$/.test(bare)) {
                const n = Number(bare);
                if (n >= cityMatch.numbered.min && n <= cityMatch.numbered.max) {
                  list.unshift({
                    value: 'Barangay ' + n,
                    label: 'Barangay ' + n,
                    meta: `${cityMatch.name} (PSGC)`
                  });
                }
              }
            }
            return list;
          }
        })
      : null;

    function syncBarangays(clearIncompatible) {
      const cityMatch = findCity(cityEl.value);
      if (barangayEl.tagName === 'SELECT') {
        populateBarangaySelect(cityEl, barangayEl, clearIncompatible);
      }

      if (clearIncompatible && barangayEl.value.trim()) {
        const check = validateBarangay(cityEl.value, barangayEl.value, false);
        if (!check.valid) {
          barangayEl.value = '';
          if (brgyDropdown) brgyDropdown.updateClear();
        }
      }
    }

    cityEl.addEventListener('change', () => syncBarangays(true));
    if (cityDropdown) cityDropdown.setItems(cityItems);
    syncBarangays(false);
  }

  global.ICD_LOCATIONS = {
    data: PSGC_DATA,
    findCity,
    validateCity,
    validateBarangay,
    formatLocation,
    createSearchableDropdown,
    attachLocationPair,
    setLocationPair
  };
})(window);
