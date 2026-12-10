/**
 * Aavishkar'27 - Campaigner Assisted Operations Script
 */

document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById('campParticipantSearch');
  const searchResultsBox = document.getElementById('participantSearchResults');
  const matchNotice = document.getElementById('participantMatchNotice');

  // Input fields
  const nameField = document.getElementById('full_name');
  const emailField = document.getElementById('email');
  const mobileField = document.getElementById('mobile');
  const instField = document.getElementById('institution');
  const deptField = document.getElementById('department');
  const yearField = document.getElementById('year_of_study');

  let debounceTimer = null;

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const query = searchInput.value.trim();
      if (query.length < 2) {
        if (searchResultsBox) searchResultsBox.style.display = 'none';
        return;
      }

      debounceTimer = setTimeout(() => {
        fetch(`${window.AAV_BASE_URL || '/Aavishkar'}/campaigner/participants/search?q=${encodeURIComponent(query)}`)
          .then(res => res.json())
          .then(data => {
            if (!searchResultsBox) return;

            if (data.results && data.results.length > 0) {
              let html = '<div style="background: #171D29; border: 1px solid #C6A45B; border-radius: 4px; max-height: 200px; overflow-y: auto;">';
              data.results.forEach(p => {
                html += `
                  <div class="search-item" style="padding: 0.65rem 1rem; border-bottom: 1px solid #343943; cursor: pointer;"
                       data-json='${JSON.stringify(p).replace(/'/g, "&apos;")}'>
                    <div style="font-weight: 700; color: #FFF;">${p.full_name}</div>
                    <div style="font-size: 0.78rem; color: #B7BEC8;">${p.institution} • ${p.mobile}</div>
                  </div>
                `;
              });
              html += '</div>';
              searchResultsBox.innerHTML = html;
              searchResultsBox.style.display = 'block';

              // Attach click handlers to search items
              searchResultsBox.querySelectorAll('.search-item').forEach(item => {
                item.addEventListener('click', () => {
                  const pData = JSON.parse(item.getAttribute('data-json'));
                  populateParticipant(pData);
                  searchResultsBox.style.display = 'none';
                  searchInput.value = '';
                });
              });
            } else {
              searchResultsBox.innerHTML = '<div style="background: #171D29; border: 1px solid #343943; padding: 0.65rem 1rem; color: #8E95A5; font-size: 0.85rem;">No matching participant found. You can enter details below to create a new participant.</div>';
              searchResultsBox.style.display = 'block';
            }
          })
          .catch(err => console.error(err));
      }, 250);
    });
  }

  function populateParticipant(p) {
    if (nameField) nameField.value = p.full_name || '';
    if (emailField) emailField.value = p.email || '';
    if (mobileField) mobileField.value = p.mobile || '';
    if (instField) instField.value = p.institution || '';
    if (deptField) deptField.value = p.department || '';
    if (yearField) yearField.value = p.year_of_study || '';

    if (matchNotice) {
      matchNotice.innerHTML = `
        <div class="alert-box info" style="margin-bottom: 1rem;">
          <svg style="width:20px;height:20px;flex-shrink:0;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
          <div>
            <strong>Existing Participant Record Matched:</strong> Loaded record for <em>${p.full_name}</em> (${p.institution}).
            <button type="button" id="btnClearMatchedParticipant" style="margin-left: 0.75rem; background: transparent; border: 1px solid #3B82F6; color: #93C5FD; padding: 0.15rem 0.5rem; font-size: 0.75rem; border-radius: 3px; cursor: pointer;">Clear / New Record</button>
          </div>
        </div>
      `;
      matchNotice.style.display = 'block';

      const clearBtn = document.getElementById('btnClearMatchedParticipant');
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          if (nameField) nameField.value = '';
          if (emailField) emailField.value = '';
          if (mobileField) mobileField.value = '';
          if (instField) instField.value = '';
          if (deptField) deptField.value = '';
          if (yearField) yearField.value = '';
          matchNotice.style.display = 'none';
        });
      }
    }
  }

  // Live fee recalculation for campaigner form
  const eventCards = document.querySelectorAll('.camp-event-card');
  const totalDisplay = document.getElementById('campFeeTotal');
  const countDisplay = document.getElementById('campSelectedCount');

  function calculateCampTotal() {
    let total = 0;
    let count = 0;

    const checked = document.querySelectorAll('.camp-event-checkbox:checked');
    checked.forEach(cb => {
      const card = cb.closest('.camp-event-card');
      const fee = parseFloat(card.getAttribute('data-fee')) || 0;
      total += fee;
      count++;
    });

    if (totalDisplay) totalDisplay.textContent = `₹${total.toFixed(2)}`;
    if (countDisplay) countDisplay.textContent = `${count} event${count !== 1 ? 's' : ''}`;
  }

  eventCards.forEach(card => {
    card.addEventListener('click', (e) => {
      if (e.target.tagName.toLowerCase() === 'input') {
        card.classList.toggle('selected', e.target.checked);
        calculateCampTotal();
        return;
      }
      const cb = card.querySelector('.camp-event-checkbox');
      if (cb) {
        cb.checked = !cb.checked;
        card.classList.toggle('selected', cb.checked);
        calculateCampTotal();
      }
    });
  });

  calculateCampTotal();
});
