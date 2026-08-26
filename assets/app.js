// Photo preview + cascading Province/District/Municipality/Ward dropdowns.
// Vanilla JS only, no build step.

document.addEventListener('DOMContentLoaded', () => {
  const copyBtn = document.getElementById('copyCaseIdBtn');
  if (copyBtn) {
    const originalLabel = copyBtn.textContent;
    copyBtn.addEventListener('click', async () => {
      const caseId = copyBtn.dataset.caseId || '';
      try {
        await navigator.clipboard.writeText(caseId);
      } catch (e) {
        const temp = document.createElement('textarea');
        temp.value = caseId;
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
      }
      copyBtn.textContent = 'Copied! / प्रतिलिपि भयो';
      copyBtn.classList.add('copied');
      setTimeout(() => {
        copyBtn.textContent = originalLabel;
        copyBtn.classList.remove('copied');
      }, 2000);
    });
  }

  const getLocBtn = document.getElementById('getLocBtn');
  if (getLocBtn) {
    getLocBtn.addEventListener('click', () => {
      const statusEl = document.getElementById('geoStatus');
      const latField = document.getElementById('latitude');
      const lonField = document.getElementById('longitude');
      if (!navigator.geolocation) {
        statusEl.textContent = 'Geolocation not supported — enter manually. / जीपीएस उपलब्ध छैन, आफै लेख्नुहोस्।';
        return;
      }
      statusEl.textContent = 'Requesting device location… / स्थान माग्दै...';
      navigator.geolocation.getCurrentPosition(
        pos => {
          latField.value = pos.coords.latitude.toFixed(6);
          lonField.value = pos.coords.longitude.toFixed(6);
          statusEl.textContent = `Location captured (±${Math.round(pos.coords.accuracy)}m) / स्थान लिइयो`;
        },
        () => {
          statusEl.textContent = 'Could not get location automatically — please enter manually. / स्थान स्वतः लिन सकिएन, आफै लेख्नुहोस्।';
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });
  }

  const photoInput = document.getElementById('photo');
  const photoPreview = document.getElementById('photoPreview');

  if (photoInput && photoPreview) {
    photoInput.addEventListener('change', () => {
      const file = photoInput.files && photoInput.files[0];
      if (!file) {
        photoPreview.textContent = 'Photo preview / फोटो पूर्वावलोकन';
        return;
      }
      const reader = new FileReader();
      reader.onload = e => {
        photoPreview.innerHTML = `<img src="${e.target.result}" alt="Recent photo preview">`;
      };
      reader.readAsDataURL(file);
    });
  }

  const provinceSelect = document.getElementById('province_id');
  const districtSelect = document.getElementById('district_id');
  const municipalitySelect = document.getElementById('municipality_id');
  const wardSelect = document.getElementById('ward_no');

  if (!provinceSelect || !districtSelect || !municipalitySelect || !wardSelect) {
    return;
  }

  const apiBase = provinceSelect.dataset.apiUrl || 'includes/address_api.php';

  function resetSelect(select, placeholderEn, placeholderNp) {
    select.innerHTML = `<option value="">${placeholderEn} / ${placeholderNp}</option>`;
    select.disabled = true;
  }

  function fillSelect(select, items, labelFn, valueFn) {
    select.innerHTML = '<option value="">Select / छान्नुहोस्</option>';
    items.forEach(item => {
      const opt = document.createElement('option');
      opt.value = valueFn ? valueFn(item) : item.id;
      opt.textContent = labelFn(item);
      select.appendChild(opt);
    });
    select.disabled = items.length === 0;
  }

  async function fetchJson(url) {
    const res = await fetch(url);
    if (!res.ok) return [];
    return res.json();
  }

  provinceSelect.addEventListener('change', async () => {
    resetSelect(districtSelect, 'Select district', 'जिल्ला छान्नुहोस्');
    resetSelect(municipalitySelect, 'Select municipality', 'पालिका छान्नुहोस्');
    resetSelect(wardSelect, 'Select ward', 'वडा छान्नुहोस्');
    if (!provinceSelect.value) return;
    const districts = await fetchJson(`${apiBase}?type=districts&province_id=${provinceSelect.value}`);
    fillSelect(districtSelect, districts, d => `${d.name_en} / ${d.name_np}`);
  });

  districtSelect.addEventListener('change', async () => {
    resetSelect(municipalitySelect, 'Select municipality', 'पालिका छान्नुहोस्');
    resetSelect(wardSelect, 'Select ward', 'वडा छान्नुहोस्');
    if (!districtSelect.value) return;
    const municipalities = await fetchJson(`${apiBase}?type=municipalities&district_id=${districtSelect.value}`);
    fillSelect(municipalitySelect, municipalities, m => `${m.name_en} / ${m.name_np}`);
  });

  municipalitySelect.addEventListener('change', async () => {
    resetSelect(wardSelect, 'Select ward', 'वडा छान्नुहोस्');
    if (!municipalitySelect.value) return;
    const wards = await fetchJson(`${apiBase}?type=wards&municipality_id=${municipalitySelect.value}`);
    fillSelect(wardSelect, wards, w => `Ward ${w.ward_no} / वडा ${w.ward_no}`, w => w.ward_no);
  });

  // Nepali (BS) date picker: keep the Day dropdown's option count in sync
  // with the real length of the selected BS month, from the server-provided
  // days-per-month table (window.HEXA_BS_DAYS, see includes/bs_date.php).
  const bsYearSelect = document.getElementById('bs_year');
  const bsMonthSelect = document.getElementById('bs_month');
  const bsDaySelect = document.getElementById('bs_day');
  const bsDays = window.HEXA_BS_DAYS;

  if (bsYearSelect && bsMonthSelect && bsDaySelect && bsDays) {
    function refreshBsDays() {
      const year = bsYearSelect.value;
      const month = parseInt(bsMonthSelect.value, 10);
      const monthLengths = bsDays[year];
      if (!monthLengths) return;
      const totalDays = monthLengths[month - 1];
      const previouslySelected = parseInt(bsDaySelect.value, 10) || 1;

      bsDaySelect.innerHTML = '';
      for (let d = 1; d <= totalDays; d++) {
        const opt = document.createElement('option');
        opt.value = d;
        opt.textContent = d;
        bsDaySelect.appendChild(opt);
      }
      bsDaySelect.value = Math.min(previouslySelected, totalDays);
    }

    bsYearSelect.addEventListener('change', refreshBsDays);
    bsMonthSelect.addEventListener('change', refreshBsDays);
  }
});
