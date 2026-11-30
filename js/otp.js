document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".inputCode").forEach((row) => {
    const boxes = [...row.querySelectorAll("input")];
    boxes.forEach((box, index) => {
      box.addEventListener("input", () => {
        box.value = box.value.replace(/\D/g, "").slice(-1);
        if (box.value && boxes[index + 1]) boxes[index + 1].focus();
      });
      box.addEventListener("keydown", (event) => {
        if (event.key === "Backspace" && !box.value && boxes[index - 1]) {
          boxes[index - 1].focus();
        }
      });
      box.addEventListener("paste", (event) => {
        const pasted = (event.clipboardData || window.clipboardData)
          .getData("text").replace(/\D/g, "").slice(0, boxes.length);
        if (!pasted) return;
        event.preventDefault();
        pasted.split("").forEach((digit, i) => { boxes[i].value = digit; });
        boxes[Math.min(pasted.length, boxes.length - 1)].focus();
      });
    });
  });
});
