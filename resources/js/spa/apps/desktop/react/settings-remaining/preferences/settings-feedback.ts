const reloadKey = 'colibri-settings-saved'

export function reloadAfterSave() {
  try {
    sessionStorage.setItem(reloadKey, '1')
  } catch {
    // Session storage may be unavailable in restricted browsing contexts.
  }

  window.location.reload()
}
