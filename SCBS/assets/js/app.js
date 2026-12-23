document.addEventListener('DOMContentLoaded', function () {
  const typeSelect = document.getElementById('consultationType');
  const locationField = document.getElementById('locationField');
  const linkField = document.getElementById('linkField');
  function updateConsultationFields() {
    if (!typeSelect || !locationField || !linkField) return;
    const online = typeSelect.value === 'Online';
    locationField.classList.toggle('d-none', online);
    linkField.classList.toggle('d-none', !online);
    const locationInput = locationField.querySelector('input');
    const linkInput = linkField.querySelector('input');
    if (locationInput) locationInput.required = !online;
    if (linkInput) linkInput.required = online;
  }
  if (typeSelect) {
    typeSelect.addEventListener('change', updateConsultationFields);
    updateConsultationFields();
  }
});
