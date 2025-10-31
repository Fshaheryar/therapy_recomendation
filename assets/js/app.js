(function () {
  const $ = (sel) => document.querySelector(sel);

  const form = $("#triageForm");
  const submitBtn = $("#submitBtn");
  const errorToast = $("#formError");
  const resultSection = $("#resultSection");
  const resultContent = $("#resultContent");
  const rawJson = $("#rawJson");
  const toggleJson = $("#toggleJson");
  const copyJson = $("#copyJson");

  const genderMap = {
    "Female": "female",
    "Male": "male",
    "Non-binary": "non_binary",
    "Prefer not to say": "prefer_not_to_say",
  };

  function setLoading(loading) {
    if (loading) {
      submitBtn.classList.add("loading");
      submitBtn.setAttribute("disabled", "true");
    } else {
      submitBtn.classList.remove("loading");
      submitBtn.removeAttribute("disabled");
    }
  }

  function showError(msg) {
    errorToast.textContent = msg || "Something went wrong.";
    errorToast.hidden = false;
    setTimeout(() => { errorToast.hidden = true; }, 5000);
  }

  function clamp(n, min, max) {
    const num = Number(n);
    if (Number.isNaN(num)) return null;
    return Math.min(Math.max(num, min), max);
  }

  function validate() {
    const age = clamp($("#age").value, 10, 100);
    const genderLabel = $("#gender").value;
    const diagnosis = ($("#diagnosis").value || "").trim();
    const who5 = clamp($("#who5").value, 0, 100);
    const gad2 = clamp($("#gad2").value, 0, 6);
    const phq2 = clamp($("#phq2").value, 0, 6);
    const pss4 = clamp($("#pss4").value, 0, 16);

    let errors = [];
    if (age === null) errors.push("Age is required and must be between 10 and 100.");
    if (!genderLabel) errors.push("Gender is required.");
    if (!diagnosis || diagnosis.length < 1 || diagnosis.length > 120) errors.push("Primary diagnosis must be 1–120 characters.");
    if (who5 === null) errors.push("WHO-5 total must be 0–100.");
    if (gad2 === null) errors.push("GAD-2 total must be 0–6.");
    if (phq2 === null) errors.push("PHQ-2 total must be 0–6.");
    if (pss4 === null) errors.push("PSS-4 total must be 0–16.");

    if (errors.length) {
      showError(errors[0]);
      return null;
    }

    return {
      age: age,
      gender: genderMap[genderLabel],
      primary_diagnosis: diagnosis,
      scores: { who5, gad2, phq2, pss4 },
    };
  }

  function riskClass(level) {
    const v = (level || "").toLowerCase();
    if (v === "low") return "low";
    if (v === "high") return "high";
    return "moderate";
  }

  function renderResult(data, inputPayload) {
    const { therapy_recommendation, risk_level, rationale, key_factors, follow_up_actions } = data;

    const header = `
      <div class="section">
        <div class="badge">${therapy_recommendation || "—"}</div>
        <span class="risk ${riskClass(risk_level)}">${risk_level || "—"}</span>
      </div>
      <p>${rationale || ""}</p>
    `;

    const factors = (key_factors || []).map(f => `<span class="chip" title="${escapeHtml(f)}">${escapeHtml(f)}</span>`).join("");
    const actions = (follow_up_actions || []).map(a => `<li>${escapeHtml(a)}</li>`).join("");

    const lists = `
      <div class="grid">
        <div class="section">
          <h3>Key factors</h3>
          <div class="chips">${factors || "<span class='muted'>—</span>"}</div>
        </div>
        <div class="section">
          <h3>Suggested next steps</h3>
          <ul class="clean">${actions || "<li>—</li>"}</ul>
        </div>
      </div>
    `;

    const chart = `
      <div class="section">
        <h3>Score Overview</h3>
        <canvas id="scoreChart" height="130"></canvas>
      </div>
    `;

    resultContent.innerHTML = header + lists + chart;
    resultSection.hidden = false;

    // Chart
    const ctx = document.getElementById("scoreChart");
    const { who5, gad2, phq2, pss4 } = inputPayload.scores;
    // eslint-disable-next-line no-undef
    new Chart(ctx, {
      type: "bar",
      data: {
        labels: ["WHO-5", "GAD-2", "PHQ-2", "PSS-4"],
        datasets: [{
          label: "Totals",
          data: [who5, gad2, phq2, pss4],
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true }
        }
      }
    });

    // Raw JSON panel
    const raw = JSON.stringify({ ok: true, data }, null, 2);
    rawJson.textContent = raw;
  }

  function escapeHtml(s){
    return String(s)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll("\"", "&quot;")
      .replaceAll("'", "&#039;");
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = validate();
    if (!payload) return;

    errorToast.hidden = true;
    setLoading(true);

    try {
      const res = await fetch("./backend/api.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });

      const text = await res.text();
      let json;
      try {
        json = JSON.parse(text);
      } catch {
        throw new Error(`Bad response format (${res.status})`);
      }

      if (!res.ok || !json.ok) {
        throw new Error(json.error || `HTTP ${res.status}`);
      }

      renderResult(json.data, payload);
      window.scrollTo({ top: resultSection.offsetTop - 16, behavior: "smooth" });
    } catch (err) {
      console.error(err);
      showError(err.message || "Failed to fetch recommendation.");
    } finally {
      setLoading(false);
    }
  });

  toggleJson.addEventListener("click", () => {
    const hidden = rawJson.hasAttribute("hidden");
    if (hidden) {
      rawJson.removeAttribute("hidden");
      toggleJson.textContent = "Hide Raw JSON";
    } else {
      rawJson.setAttribute("hidden", "");
      toggleJson.textContent = "Show Raw JSON";
    }
  });

  copyJson.addEventListener("click", async () => {
    try {
      await navigator.clipboard.writeText(rawJson.textContent || "");
      copyJson.textContent = "Copied!";
      setTimeout(() => (copyJson.textContent = "Copy JSON"), 1200);
    } catch {
      showError("Copy failed");
    }
  });
})();
