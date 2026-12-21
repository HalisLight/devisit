// Mobile Navigation
const toggle = document.querySelector(".nav-toggle");
const nav = document.getElementById("nav");
if (toggle && nav) {
  toggle.addEventListener("click", () => {
    const open = nav.classList.toggle("is-open");
    toggle.setAttribute("aria-expanded", String(open));
  });
}

// Bewegung: Parallax, auseinanderdriftende Bausteine und Fortschrittslinie
const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const layers = Array.from(document.querySelectorAll("[data-parallax]"));
const blocks = Array.from(document.querySelectorAll("[data-depth]"));
const path = document.querySelector(".path");

if (reduceMotion) {
  // SMIL-Animationen (Blinzeln) im Endzustand anhalten
  document.querySelectorAll("svg").forEach((svg) => {
    if (svg.pauseAnimations) {
      svg.setCurrentTime(3);
      svg.pauseAnimations();
    }
  });
} else {
  document.documentElement.classList.add("js-motion");

  // Puzzle-Raster: Bausteine rutschen beim Hereinscrollen an ihren Platz
  const grids = document.querySelectorAll(".pgrid");
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-in");
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });
    grids.forEach((grid) => io.observe(grid));
  } else {
    grids.forEach((grid) => grid.classList.add("is-in"));
  }

  let ticking = false;

  const update = () => {
    ticking = false;
    const vh = window.innerHeight;

    // Ebenen bewegen sich relativ zur Bildschirmmitte ihres Abschnitts
    layers.forEach((el) => {
      const rect = el.parentElement.getBoundingClientRect();
      if (rect.bottom < 0 || rect.top > vh) return;
      const offset = rect.top + rect.height / 2 - vh / 2;
      el.style.transform = `translate3d(0, ${(offset * parseFloat(el.dataset.parallax)).toFixed(1)}px, 0)`;
    });

    // Höhere Bausteine heben beim Scrollen stärker ab
    const y = Math.min(window.scrollY, vh);
    blocks.forEach((el) => {
      el.style.transform = `translateY(${(-y * parseFloat(el.dataset.depth)).toFixed(1)}px)`;
    });

    if (path) {
      const rect = path.getBoundingClientRect();
      // 0 wenn der Pfad unten ins Bild kommt, 1 bei 40 % Bildhöhe
      const progress = Math.min(1, Math.max(0, (vh * 0.9 - rect.top) / (vh * 0.5)));
      path.style.setProperty("--draw", String(1 - progress));
    }
  };

  const onScroll = () => {
    if (!ticking) {
      ticking = true;
      requestAnimationFrame(update);
    }
  };

  window.addEventListener("scroll", onScroll, { passive: true });
  window.addEventListener("resize", onScroll);
  update();
}

// Schiebepuzzle im Hero: mischt sich, ordnet sich Zug um Zug selbst und lässt Besucher mitschieben
const puzzle = document.querySelector(".puzzle");
if (puzzle) {
  const tiles = Array.from(puzzle.querySelectorAll(".ptile"));
  const status = document.querySelector(".puzzle-status");
  const shuffleBtn = document.querySelector(".puzzle-shuffle");
  const SIZE = 3;
  const pos = tiles.map((_, i) => i); // Feld jedes Bausteins; gelöst: Baustein i auf Feld i
  let empty = SIZE * SIZE - 1;
  let history = []; // Bausteine, die beim Mischen bewegt wurden
  let timer = null;
  let auto = !reduceMotion;

  const neighbours = (cell) => {
    const r = Math.floor(cell / SIZE);
    const c = cell % SIZE;
    const list = [];
    if (r > 0) list.push(cell - SIZE);
    if (r < SIZE - 1) list.push(cell + SIZE);
    if (c > 0) list.push(cell - 1);
    if (c < SIZE - 1) list.push(cell + 1);
    return list;
  };

  // Jeder Stein wird als isometrischer Würfel gezeichnet (Form wie in Version 2).
  // Die Vorderseite trägt den Logo-Ausschnitt seines Zielfeldes und die Beschriftung.
  const wrapLabel = (text) => {
    const lines = [];
    text.split(" ").forEach((word) => {
      const last = lines[lines.length - 1];
      if (last && (last + " " + word).length <= 13) lines[lines.length - 1] = last + " " + word;
      else lines.push(word);
    });
    return lines;
  };

  tiles.forEach((tile, i) => {
    const label = tile.textContent.trim();
    const hc = i % SIZE;
    const hr = Math.floor(i / SIZE);
    const text = wrapLabel(label)
      .reverse()
      .map((line, n) => `<text class="label" x="5" y="${58 - n * 10}">${line}</text>`)
      .join("");
    tile.setAttribute("aria-label", label);
    tile.innerHTML = `<svg viewBox="-55.4 0 110.8 128" aria-hidden="true" focusable="false">
      <path class="f-top" d="M0 0 L55.4 32 L0 64 L-55.4 32 Z"/>
      <path class="f-right" d="M0 64 L55.4 32 L55.4 96 L0 128 Z"/>
      <g transform="matrix(0.8656 0.5 0 1 -55.4 32)">
        <rect class="f-left" width="64" height="64"/>
        <svg width="64" height="64" overflow="hidden">
          <image href="assets/img/puzzle-logo.svg" x="${-hc * 64}" y="${-hr * 64}" width="192" height="192" preserveAspectRatio="none"/>
        </svg>
        <rect class="veil" width="64" height="64"/>
        ${text}
      </g>
    </svg>`;
  });

  // Nähere Würfel (weiter rechts, weiter oben) liegen vorn
  const depth = (cell) => (cell % SIZE) + (SIZE - 1 - Math.floor(cell / SIZE));

  const render = (moving = -1, from = -1) => {
    const movable = neighbours(empty);
    tiles.forEach((tile, i) => {
      tile.style.setProperty("--col", pos[i] % SIZE);
      tile.style.setProperty("--row", Math.floor(pos[i] / SIZE));
      const z = i === moving ? Math.max(depth(pos[i]), depth(from)) : depth(pos[i]);
      tile.style.zIndex = String(z + 1);
      tile.classList.toggle("is-movable", movable.includes(pos[i]));
    });
  };

  const isSolved = () => pos.every((cell, i) => cell === i);

  let zTimer = null;
  const slide = (id) => {
    if (!neighbours(empty).includes(pos[id])) return false;
    const from = pos[id];
    [pos[id], empty] = [empty, pos[id]];
    // Während der Bewegung liegt der Würfel über beiden Feldern, danach normal einsortiert
    render(id, from);
    clearTimeout(zTimer);
    zTimer = setTimeout(() => render(), 470);
    return true;
  };

  // Zufälliger Weg des freien Feldes, ohne direkt zurückzuschieben
  const scrambleMoves = (count) => {
    const moves = [];
    let last = -1;
    let cell = empty;
    const p = pos.slice();
    for (let n = 0; n < count; n++) {
      const options = neighbours(cell).filter((c) => c !== last);
      const next = options[Math.floor(Math.random() * options.length)];
      const id = p.indexOf(next);
      [p[id], cell] = [cell, next];
      last = p[id];
      moves.push(id);
    }
    return moves;
  };

  const setStatus = (text) => { if (status) status.textContent = text; };

  const stopAuto = () => {
    auto = false;
    clearTimeout(timer);
  };

  const play = (moves, delay, done) => {
    let i = 0;
    const step = () => {
      if (!auto) return;
      if (i >= moves.length) return done();
      slide(moves[i++]);
      timer = setTimeout(step, delay);
    };
    step();
  };

  const solveAuto = () => {
    setStatus("Die Bausteine finden ihren Platz …");
    puzzle.classList.remove("is-solved");
    play(history.slice().reverse(), 650, () => {
      history = [];
      puzzle.classList.add("is-solved");
      setStatus("Alle Bausteine an ihrem Platz.");
      timer = setTimeout(() => {
        // Langsam neu mischen und wieder ordnen, solange niemand eingreift
        history = scrambleMoves(12);
        setStatus("Neue Ausgangslage …");
        puzzle.classList.remove("is-solved");
        play(history, 420, () => { timer = setTimeout(solveAuto, 900); });
      }, 5000);
    });
  };

  const scrambleInstant = (count) => {
    const moves = scrambleMoves(count);
    puzzle.classList.add("no-anim");
    moves.forEach(slide);
    void puzzle.offsetWidth; // Positionen ohne Übergang übernehmen
    puzzle.classList.remove("no-anim", "is-solved");
    return moves;
  };

  tiles.forEach((tile, id) => {
    tile.addEventListener("click", () => {
      if (!neighbours(empty).includes(pos[id])) return;
      stopAuto();
      slide(id);
      if (isSolved()) {
        puzzle.classList.add("is-solved");
        setStatus("Gelöst – so fügt sich Ihre Digitalisierung zusammen.");
      } else {
        puzzle.classList.remove("is-solved");
        setStatus("Ihr Zug: Klicken Sie auf einen Baustein neben dem freien Feld.");
      }
    });
  });

  if (shuffleBtn) {
    shuffleBtn.addEventListener("click", () => {
      stopAuto();
      scrambleInstant(30);
      setStatus("Ihr Zug: Klicken Sie auf einen Baustein neben dem freien Feld.");
    });
  }

  render();
  if (auto) {
    history = scrambleInstant(16);
    timer = setTimeout(solveAuto, 1000);
  } else {
    puzzle.classList.add("is-solved");
    setStatus("Klicken Sie auf einen Baustein neben dem freien Feld, um ihn zu verschieben.");
  }
}
