(() => {
  'use strict'

  const editor = document.getElementById('ocn-metrika-editor')
  if (!editor) return

  // Kit observes hidden to reload history and backups when their tab becomes active.
  const panels = editor.querySelectorAll(':scope > .tab-content > [role="tabpanel"]')
  editor.querySelector('[role="tablist"]').addEventListener('shown.bs.tab', event => {
    for (const panel of panels) panel.hidden = panel.id !== event.target.getAttribute('aria-controls')
  })

  const reset = document.querySelector('[data-settings-reset]')
  reset.addEventListener('click', () => {
    if (document.querySelector('button[form="form-analytics"][type="submit"]:disabled')) return
    if (window.confirm(reset.dataset.confirm)) location.reload()
  })
})()
