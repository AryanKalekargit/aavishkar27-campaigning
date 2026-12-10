/**
 * Aavishkar'27 - Public Registration Dynamic Fee & Selection Engine
 */

document.addEventListener('DOMContentLoaded', () => {
  const eventCards = document.querySelectorAll('.event-card-item');
  const summaryItemsContainer = document.getElementById('summary-items-list');
  const summaryTotalElement = document.getElementById('summary-total-amount');
  const registrationForm = document.getElementById('publicRegistrationForm');
  const submitButton = document.getElementById('btnSubmitRegistration');

  function updateSummary() {
    let total = 0;
    let selectedCount = 0;
    let html = '';

    const checkedBoxes = document.querySelectorAll('.event-checkbox:checked');
    checkedBoxes.forEach(cb => {
      const card = cb.closest('.event-card-item');
      const name = card.getAttribute('data-name');
      const fee = parseFloat(card.getAttribute('data-fee')) || 0;
      
      total += fee;
      selectedCount++;
      html += `
        <div class="summary-row">
          <span>${name}</span>
          <span style="font-weight: 600; color: #FFF;">₹${fee.toFixed(2)}</span>
        </div>
      `;
    });

    if (selectedCount === 0) {
      html = '<div style="color: #8E95A5; font-size: 0.85rem; padding: 0.5rem 0;">No events selected yet. Click event cards above to select.</div>';
      if (submitButton) submitButton.disabled = true;
    } else {
      if (submitButton) submitButton.disabled = false;
    }

    if (summaryItemsContainer) {
      summaryItemsContainer.innerHTML = html;
    }
    if (summaryTotalElement) {
      summaryTotalElement.textContent = `₹${total.toFixed(2)}`;
    }
  }

  // Handle card click
  eventCards.forEach(card => {
    card.addEventListener('click', (e) => {
      // Avoid double trigger if clicking directly on checkbox input
      if (e.target.tagName.toLowerCase() === 'input') {
        const cb = e.target;
        card.classList.toggle('selected', cb.checked);
        updateSummary();
        return;
      }

      const cb = card.querySelector('.event-checkbox');
      if (cb) {
        cb.checked = !cb.checked;
        card.classList.toggle('selected', cb.checked);
        updateSummary();
      }
    });
  });

  // Client-side validation on submit
  if (registrationForm) {
    registrationForm.addEventListener('submit', (e) => {
      const selected = document.querySelectorAll('.event-checkbox:checked');
      if (selected.length === 0) {
        e.preventDefault();
        alert('Please select at least one symposium event to proceed with registration.');
        return false;
      }

      const mobileInput = document.getElementById('mobile');
      if (mobileInput) {
        const val = mobileInput.value.replace(/[^0-9]/g, '');
        if (val.length < 10) {
          e.preventDefault();
          alert('Please enter a valid 10-digit mobile number.');
          mobileInput.focus();
          return false;
        }
      }
    });
  }

  // Initial calculation
  updateSummary();
});
