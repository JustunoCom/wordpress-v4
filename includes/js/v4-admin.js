function ju4_generate_random_token() {
  const element = document.getElementById("ju4_justuno_woocommerce_token");
  if (!element) {
    return;
  }
  // 32 bytes from the browser's CSPRNG, hex encoded (64 chars).
  const bytes = new Uint8Array(32);
  window.crypto.getRandomValues(bytes);
  element.value = Array.from(bytes, function (b) {
    return b.toString(16).padStart(2, "0");
  }).join("");
}
