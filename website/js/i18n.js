/**
 * Integrated Hajj Services Platform - Language Switcher
 */
function switchLanguage(targetLang) {
  const currentPath = window.location.pathname + window.location.search;
  const basePath = window.location.pathname.includes('/website/')
    ? window.location.pathname.substring(0, window.location.pathname.indexOf('/website/') + 9)
    : '/website/';
  window.location.href = basePath + 'switch_lang.php?lang=' + encodeURIComponent(targetLang) + '&redirect=' + encodeURIComponent(currentPath);
}
