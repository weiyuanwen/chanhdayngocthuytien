const chapters = [
  {
    title: ["Cây giống", "chanh dây"],
    description: "Hành trình bắt đầu từ một cây giống nhỏ trong bầu ươm.",
    photo: "/hanh-trinh-chanh-day/nursery.webp",
    caption: "Cây giống tại vườn ươm",
  },
  {
    title: ["Bên trong", "bầu rễ"],
    description: "Nhìn gần bầu đất để thấy những sợi rễ trắng đan quanh gốc cây.",
    photo: "/hanh-trinh-chanh-day/roots-detail.webp",
    photoVersion: "?v=5",
    caption: "Cận cảnh bộ rễ",
  },
  {
    title: ["Đậu trái", "trên giàn"],
    description: "Trên giàn, những trái xanh lớn dần giữa các lớp lá.",
    photo: "/hanh-trinh-chanh-day/vine.webp",
    caption: "Trái xanh trên giàn",
    source: ["PeaceLoveHarmony", "https://commons.wikimedia.org/wiki/File:Passiflora_edulis_immature_fruit.jpg"],
  },
  {
    title: ["Đến mùa", "trái chín"],
    description: "Trái chín có lớp vỏ sẫm màu, bên trong là phần ruột vàng óng.",
    photo: "/hanh-trinh-chanh-day/harvest.webp",
    caption: "Chanh dây sau thu hoạch",
    source: ["Ivar Leidus", "https://commons.wikimedia.org/wiki/File:Passion_fruits_-_whole_and_halved.jpg"],
  },
];

const frame = document.querySelector(".frame");
const art = document.querySelector(".art");
const subjects = [...document.querySelectorAll(".subject")];
const buttons = [...document.querySelectorAll("[data-stage]")];
const title = document.querySelector("#title");
const description = document.querySelector("#description");
const detailImage = document.querySelector("#detail-image");
const caption = document.querySelector("#detail-caption");
const credit = document.querySelector(".photo-credit");
const source = document.querySelector("#photo-source");
const hint = document.querySelector("#hint");
const reducedMotion = matchMedia("(prefers-reduced-motion: reduce)");
const touchInput = matchMedia("(pointer: coarse)");
const end = chapters.length - 1;
const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

let progress = 0;
let target = 0;
let active = 0;
let animation = 0;
let settle;
let wheelStart;
let gesture;

function updateHint() {
  frame.classList.toggle("at-end", active === end);
  hint.textContent = active === end
    ? (touchInput.matches ? "Vuốt xuống để xem lại" : "Cuộn lên để xem lại")
    : (touchInput.matches ? "Vuốt lên để khám phá" : "Cuộn để khám phá");
}
touchInput.addEventListener("change", updateHint);
updateHint();

function render() {
  frame.style.setProperty("--p", progress);
  frame.style.setProperty("--mood", Math.max(0, progress - 2));
  subjects.forEach((subject, index) => {
    const distance = clamp(progress - index, -1, 1);
    const opacity = Math.pow(1 - Math.abs(distance), 1.35);
    subject.style.opacity = opacity;
    subject.style.transform = reducedMotion.matches ? "" :
      `translateY(${-distance * 19}%) scale(${1 + distance * 0.23}) rotate(${distance * -12}deg)`;
  });
  const current = Math.round(progress);
  if (current === active) return;
  active = current;
  const chapter = chapters[current];
  const accent = document.createElement("em");
  accent.textContent = chapter.title[1];
  title.replaceChildren(chapter.title[0], document.createElement("br"), accent);
  description.textContent = chapter.description;
  detailImage.src = `${chapter.photo}${chapter.photoVersion ?? ""}`;
  detailImage.alt = chapter.caption;
  caption.textContent = chapter.caption;
  credit.hidden = !chapter.source;
  if (chapter.source) {
    [source.textContent, source.href] = chapter.source;
  }
  buttons.forEach((button, index) => {
    if (index === active) button.setAttribute("aria-current", "step");
    else button.removeAttribute("aria-current");
  });
  updateHint();
}

function tick() {
  const difference = target - progress;
  progress = Math.abs(difference) < 0.002 ? target : progress + difference * 0.19;
  render();
  animation = progress === target ? 0 : requestAnimationFrame(tick);
}

function move(value) {
  target = clamp(value, 0, end);
  if (reducedMotion.matches) {
    progress = Math.round(target);
    render();
  } else if (!animation) {
    animation = requestAnimationFrame(tick);
  }
}

function choose(index) {
  clearTimeout(settle);
  wheelStart = undefined;
  move(index);
}

buttons.forEach((button, index) => button.addEventListener("click", () => choose(index)));
frame.addEventListener("wheel", (event) => {
  if (event.ctrlKey || Math.abs(event.deltaY) < Math.abs(event.deltaX)) return;
  event.preventDefault();
  const unit = event.deltaMode === 1 ? 18 : event.deltaMode === 2 ? frame.clientHeight : 1;
  const change = clamp(event.deltaY * unit / 260, -1, 1);
  wheelStart ??= Math.round(target);
  move(target + change);
  clearTimeout(settle);
  settle = setTimeout(() => {
    const distance = target - wheelStart;
    const step = Math.abs(distance) >= 0.2 ? Math.sign(distance) : 0;
    choose(Math.round(target) === wheelStart ? wheelStart + step : Math.round(target));
  }, 220);
}, { passive: false });

document.addEventListener("keydown", (event) => {
  if (event.altKey || event.ctrlKey || event.metaKey) return;
  const offsets = { ArrowDown: 1, ArrowRight: 1, PageDown: 1, ArrowUp: -1, ArrowLeft: -1, PageUp: -1 };
  const offset = offsets[event.key];
  if (!offset && event.key !== "Home" && event.key !== "End") return;
  event.preventDefault();
  choose(event.key === "Home" ? 0 : event.key === "End" ? end : Math.round(target) + offset);
});

function tilt(x, y) {
  if (reducedMotion.matches) return;
  art.style.setProperty("--tilt-x", `${clamp(y, -12, 12)}deg`);
  art.style.setProperty("--tilt-y", `${clamp(x, -24, 24)}deg`);
}

frame.addEventListener("pointerdown", (event) => {
  if (!event.isPrimary || event.button !== 0 || event.target.closest("button, a")) return;
  if (event.pointerType === "mouse" && !art.contains(event.target)) return;
  clearTimeout(settle);
  wheelStart = undefined;
  gesture = { id: event.pointerId, x: event.clientX, y: event.clientY, start: target, canTilt: art.contains(event.target) };
  frame.setPointerCapture(event.pointerId);
});
frame.addEventListener("pointermove", (event) => {
  if (gesture?.id !== event.pointerId) {
    if (event.pointerType === "mouse" && art.contains(event.target)) {
      const rect = art.getBoundingClientRect();
      tilt((event.clientX - rect.left - rect.width / 2) / rect.width * 28,
        (rect.height / 2 - event.clientY + rect.top) / rect.height * 18);
    }
    return;
  }
  const dx = event.clientX - gesture.x;
  const dy = gesture.y - event.clientY;
  if (!gesture.axis && Math.max(Math.abs(dx), Math.abs(dy)) > 10) {
    gesture.axis = Math.abs(dy) > Math.abs(dx) && event.pointerType !== "mouse" ? "vertical" : "horizontal";
  }
  if (gesture.axis === "vertical") {
    move(gesture.start + dy / Math.min(220, frame.clientHeight * 0.4));
  } else if (gesture.canTilt && gesture.axis) {
    tilt(dx / 5, dy / 6);
  }
});

function endGesture(event) {
  if (gesture?.id !== event.pointerId) return;
  if (gesture.axis === "vertical") {
    const dy = gesture.y - event.clientY;
    const destination = event.type === "pointercancel" || Math.abs(dy) < 38
      ? Math.round(gesture.start)
      : Math.sign(dy) > 0 ? Math.max(Math.floor(gesture.start) + 1, Math.round(target))
        : Math.min(Math.ceil(gesture.start) - 1, Math.round(target));
    choose(destination);
  }
  gesture = undefined;
  tilt(0, 0);
}
frame.addEventListener("pointerup", endGesture);
frame.addEventListener("pointercancel", endGesture);
art.addEventListener("pointerleave", () => {
  if (!gesture) tilt(0, 0);
});
