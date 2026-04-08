/* NPATS — interactive landing/dashboard (UI-only)
   Vanilla JS (ES6+), modular-ish structure, i18n centralized, accessible.
*/

(() => {
  "use strict";

  /* =========================
     Utilities
     ========================= */
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const clamp = (n, a, b) => Math.min(b, Math.max(a, n));
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const nowISODate = () => new Date().toISOString().slice(0, 10);
  const fmtInt = (n) => new Intl.NumberFormat().format(Math.round(n));

  const storage = {
    get(key, fallback = null) {
      try {
        const raw = localStorage.getItem(key);
        return raw == null ? fallback : JSON.parse(raw);
      } catch {
        return fallback;
      }
    },
    set(key, value) {
      try {
        localStorage.setItem(key, JSON.stringify(value));
      } catch {
        // ignore
      }
    },
  };

  function hashSeed(str) {
    // deterministic (FNV-1a-ish)
    let h = 2166136261;
    for (let i = 0; i < str.length; i++) {
      h ^= str.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return (h >>> 0) / 4294967296;
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function focusRing(el) {
    if (!el) return;
    el.setAttribute("tabindex", el.getAttribute("tabindex") ?? "-1");
    el.focus({ preventScroll: true });
  }

  /* =========================
     i18n (centralized strings)
     ========================= */
  const I18N = {
    en: {
      nav: {
        home: "Home",
        dash: "Dashboard",
        apply: "Apply",
        track: "Track Application",
        processing: "Processing",
        release: "Release",
        users: "Users",
        contact: "Contact",
        login: "Sign in",
        logout: "Logout",
      },
      audio: { play: "Play audio", stop: "Stop audio" },
      hero: {
        badge: "Government-grade security · Real-time visibility",
        titleA: "Track Your Passport Journey",
        titleB: "in Real Time",
        sub: "A seamless, transparent, and secure way to manage your passport application—from submission to collection.",
        portalCta: "Sign in to live portal",
        ctaApply: "Apply (UI demo)",
        ctaTrack: "Track (UI demo)",
        stat1: "Avg. Processing",
        stat2: "Verification",
        stat3: "Uptime",
      },
      sections: {
        featuresTitle: "Futuristic features built for trust",
        featuresSub: "Designed for applicants, officers, and administrators—one secure platform with clear, auditable workflows.",
        dashTitle: "Dashboard preview",
        dashSub: "Static sample data—wire to PHP/MySQL later.",
        trackTitle: "Tracking preview",
        trackSub: "Enter an application number to view the stage timeline (UI only).",
        applyTitle: "Application form preview",
        applySub: "Beautiful UI shell for officer capture. Connect this form to PHP later.",
        smartTitle: "Smart features (concept)",
        smartSub: "High-fidelity UI previews for next-gen experiences—connect logic later.",
        contactTitle: "Contact",
        contactSub: "For support and enquiries (UI only).",
      },
      dashboard: {
        kpiTotal: "Total Applications",
        kpiProcessing: "Processing",
        kpiReady: "Ready for Collection",
        stageTitle: "Stage completion (sample)",
        sync: "Last sync:",
        refresh: "Refresh (UI)",
        hint: "Hook these cards to live metrics endpoints later.",
        activity: "Activity log",
        audit: "Audit-ready",
      },
      track: {
        trackNow: "Track now",
        applicantView: "Applicant view",
        appNo: "Application Number",
        trackBtn: "Track Now",
        privacy: "For privacy, tracking will only reveal stage info—no sensitive identity details.",
        resultsTitle: "Stage results (sample)",
      },
      apply: {
        formTitle: "New Passport Application",
        meta: "UI only · validation-ready",
        legend: "Applicant details",
        fullName: "Full Name",
        nationalId: "National ID",
        email: "Email Address",
        phone: "Phone Number",
        passportType: "Passport Type",
        upload: "Applicant Image Upload",
        submit: "Submit Application",
        reset: "Reset",
        hint: "Server-side validation + CSRF will be added in PHP.",
        selectType: "Select type",
        normal: "Normal",
        express: "Express",
      },
      smart: {
        aiTitle: "AI Assistant",
        needHelp: "“Need help?”",
        clear: "Clear",
        send: "Send",
        notifTitle: "Notification preview",
        workflowTitle: "Officer workflow",
      },
      contact: {
        supportTitle: "Support center",
        hours: "Hours: 08:00–17:00",
        sendTitle: "Send a message",
        name: "Name",
        message: "Message",
        send: "Send",
      },
      stages: [
        "Application Submitted",
        "Document Verification",
        "Biometric Capture",
        "Background Check",
        "Passport Printing",
        "Ready for Collection",
        "Passport Released",
      ],
      statuses: { Pending: "Pending", "In-progress": "In-progress", Completed: "Completed", Rejected: "Rejected" },
      errors: {
        invalidName: "Please enter a valid full name.",
        invalidEmail: "Please enter a valid email address.",
        invalidPhone: "Please enter a valid phone number.",
        invalidId: "Please enter a valid national ID.",
        invalidType: "Please select a passport type.",
      },
      audioHints: {
        invalid: "Some fields need attention. Please review the highlighted inputs.",
      },
    },
    fr: {
      nav: {
        home: "Accueil",
        dash: "Tableau de bord",
        apply: "Demander",
        track: "Suivre la demande",
        processing: "Traitement",
        release: "Délivrance",
        users: "Utilisateurs",
        contact: "Contact",
        login: "Connexion",
        logout: "Déconnexion",
      },
      audio: { play: "Lecture audio", stop: "Arrêter l’audio" },
      hero: {
        badge: "Sécurité de niveau gouvernemental · Visibilité en temps réel",
        titleA: "Suivez votre parcours de passeport",
        titleB: "en temps réel",
        sub: "Une méthode fluide, transparente et sécurisée pour gérer votre demande de passeport.",
        portalCta: "Connexion au portail réel",
        ctaApply: "Demander (démo UI)",
        ctaTrack: "Suivre (démo UI)",
        stat1: "Délai moyen",
        stat2: "Vérification",
        stat3: "Disponibilité",
      },
      sections: {
        featuresTitle: "Fonctionnalités futuristes axées sur la confiance",
        featuresSub: "Conçu pour les demandeurs, agents et administrateurs—une plateforme sécurisée et traçable.",
        dashTitle: "Aperçu du tableau de bord",
        dashSub: "Données statiques—à connecter à PHP/MySQL plus tard.",
        trackTitle: "Aperçu du suivi",
        trackSub: "Saisissez un numéro de demande pour voir la chronologie (UI uniquement).",
        applyTitle: "Aperçu du formulaire",
        applySub: "UI élégante pour la saisie. À connecter à PHP plus tard.",
        smartTitle: "Fonctions intelligentes (concept)",
        smartSub: "Aperçus UI haute fidélité—à connecter plus tard.",
        contactTitle: "Contact",
        contactSub: "Support et demandes (UI uniquement).",
      },
      dashboard: {
        kpiTotal: "Total des demandes",
        kpiProcessing: "En traitement",
        kpiReady: "Prêt à retirer",
        stageTitle: "Avancement des étapes (exemple)",
        sync: "Dernière synchro :",
        refresh: "Actualiser (UI)",
        hint: "Connectez ces cartes à des métriques réelles plus tard.",
        activity: "Journal d’activité",
        audit: "Traçabilité",
      },
      track: {
        trackNow: "Suivre maintenant",
        applicantView: "Vue demandeur",
        appNo: "Numéro de demande",
        trackBtn: "Suivre",
        privacy: "Pour la confidentialité, seul l’état des étapes est affiché.",
        resultsTitle: "Résultats des étapes (exemple)",
      },
      apply: {
        formTitle: "Nouvelle demande de passeport",
        meta: "UI uniquement · prête à valider",
        legend: "Informations du demandeur",
        fullName: "Nom complet",
        nationalId: "ID national",
        email: "Adresse e-mail",
        phone: "Téléphone",
        passportType: "Type de passeport",
        upload: "Photo du demandeur",
        submit: "Envoyer",
        reset: "Réinitialiser",
        hint: "Validation côté serveur + CSRF à ajouter en PHP.",
        selectType: "Choisir le type",
        normal: "Normal",
        express: "Express",
      },
      smart: {
        aiTitle: "Assistant IA",
        needHelp: "« Besoin d’aide ? »",
        clear: "Effacer",
        send: "Envoyer",
        notifTitle: "Aperçu des notifications",
        workflowTitle: "Flux agent",
      },
      contact: {
        supportTitle: "Centre d’assistance",
        hours: "Horaires : 08:00–17:00",
        sendTitle: "Envoyer un message",
        name: "Nom",
        message: "Message",
        send: "Envoyer",
      },
      stages: [
        "Demande soumise",
        "Vérification des documents",
        "Capture biométrique",
        "Vérification d’antécédents",
        "Impression du passeport",
        "Prêt à retirer",
        "Passeport remis",
      ],
      statuses: { Pending: "En attente", "In-progress": "En cours", Completed: "Terminé", Rejected: "Rejeté" },
      errors: {
        invalidName: "Veuillez saisir un nom complet valide.",
        invalidEmail: "Veuillez saisir une adresse e-mail valide.",
        invalidPhone: "Veuillez saisir un numéro de téléphone valide.",
        invalidId: "Veuillez saisir un ID national valide.",
        invalidType: "Veuillez sélectionner un type de passeport.",
      },
      audioHints: {
        invalid: "Certains champs nécessitent une attention. Veuillez vérifier les champs en surbrillance.",
      },
    },
    ar: {
      nav: {
        home: "الرئيسية",
        dash: "لوحة التحكم",
        apply: "التقديم",
        track: "تتبع الطلب",
        processing: "المعالجة",
        release: "الإصدار",
        users: "المستخدمون",
        contact: "تواصل",
        login: "تسجيل الدخول",
        logout: "تسجيل الخروج",
      },
      audio: { play: "تشغيل الصوت", stop: "إيقاف الصوت" },
      hero: {
        badge: "أمان بمستوى حكومي · شفافية لحظية",
        titleA: "تتبع رحلة جواز سفرك",
        titleB: "بالوقت الحقيقي",
        sub: "طريقة سلسة وشفافة وآمنة لإدارة طلب جواز السفر من التقديم حتى الاستلام.",
        portalCta: "تسجيل الدخول للبوابة الحية",
        ctaApply: "تقديم (واجهة تجريبية)",
        ctaTrack: "تتبع (واجهة تجريبية)",
        stat1: "المدة المتوسطة",
        stat2: "التحقق",
        stat3: "التوفر",
      },
      sections: {
        featuresTitle: "ميزات مستقبلية مبنية على الثقة",
        featuresSub: "مصمم للمتقدمين والموظفين والإدارة—منصة واحدة آمنة وواضحة.",
        dashTitle: "معاينة لوحة التحكم",
        dashSub: "بيانات ثابتة—اربطها بـ PHP/MySQL لاحقاً.",
        trackTitle: "معاينة التتبع",
        trackSub: "أدخل رقم الطلب لعرض المراحل (واجهة فقط).",
        applyTitle: "معاينة نموذج التقديم",
        applySub: "واجهة جميلة جاهزة للربط مع PHP لاحقاً.",
        smartTitle: "ميزات ذكية (تصوّر)",
        smartSub: "معاينات عالية الجودة—اربط المنطق لاحقاً.",
        contactTitle: "تواصل",
        contactSub: "للدعم والاستفسارات (واجهة فقط).",
      },
      dashboard: {
        kpiTotal: "إجمالي الطلبات",
        kpiProcessing: "قيد المعالجة",
        kpiReady: "جاهز للاستلام",
        stageTitle: "تقدم المراحل (مثال)",
        sync: "آخر تحديث:",
        refresh: "تحديث (واجهة)",
        hint: "اربط هذه البطاقات بالبيانات الحقيقية لاحقاً.",
        activity: "سجل النشاط",
        audit: "قابل للتدقيق",
      },
      track: {
        trackNow: "تتبع الآن",
        applicantView: "واجهة المتقدم",
        appNo: "رقم الطلب",
        trackBtn: "تتبع",
        privacy: "لأجل الخصوصية، سيتم عرض حالة المراحل فقط دون تفاصيل حساسة.",
        resultsTitle: "نتائج المراحل (مثال)",
      },
      apply: {
        formTitle: "طلب جواز سفر جديد",
        meta: "واجهة فقط · جاهزة للتحقق",
        legend: "بيانات المتقدم",
        fullName: "الاسم الكامل",
        nationalId: "الهوية الوطنية",
        email: "البريد الإلكتروني",
        phone: "رقم الهاتف",
        passportType: "نوع الجواز",
        upload: "صورة المتقدم",
        submit: "إرسال",
        reset: "إعادة ضبط",
        hint: "سيتم إضافة تحقق الخادم و CSRF في PHP.",
        selectType: "اختر النوع",
        normal: "عادي",
        express: "مستعجل",
      },
      smart: {
        aiTitle: "مساعد ذكي",
        needHelp: "«تحتاج مساعدة؟»",
        clear: "مسح",
        send: "إرسال",
        notifTitle: "معاينة الإشعارات",
        workflowTitle: "سير عمل الموظف",
      },
      contact: {
        supportTitle: "مركز الدعم",
        hours: "الساعات: 08:00–17:00",
        sendTitle: "أرسل رسالة",
        name: "الاسم",
        message: "الرسالة",
        send: "إرسال",
      },
      stages: [
        "تم تقديم الطلب",
        "التحقق من المستندات",
        "التقاط القياسات الحيوية",
        "فحص الخلفية",
        "طباعة الجواز",
        "جاهز للاستلام",
        "تم تسليم الجواز",
      ],
      statuses: { Pending: "قيد الانتظار", "In-progress": "قيد التنفيذ", Completed: "مكتمل", Rejected: "مرفوض" },
      errors: {
        invalidName: "يرجى إدخال اسم كامل صحيح.",
        invalidEmail: "يرجى إدخال بريد إلكتروني صحيح.",
        invalidPhone: "يرجى إدخال رقم هاتف صحيح.",
        invalidId: "يرجى إدخال رقم هوية صحيح.",
        invalidType: "يرجى اختيار نوع الجواز.",
      },
      audioHints: {
        invalid: "هناك حقول تحتاج إلى انتباه. يرجى مراجعة الحقول المميزة.",
      },
    },
  };

  const SUPPORTED_LANGS = ["en", "fr", "ar"];

  /* =========================
     Theme
     ========================= */
  const THEME_KEY = "npats_theme_v1";
  const LANG_KEY = "npats_lang_v1";

  const THEMES = {
    dark: {
      name: "dark",
      vars: {
        "--bg-0": "#060a16",
        "--bg-1": "#080d1f",
        "--bg-2": "#0a1230",
        "--text": "rgba(245, 247, 255, .92)",
        "--muted": "rgba(245, 247, 255, .68)",
      },
      gradients: [
        { a: "rgba(106,92,255,.35)", b: "rgba(78,240,255,.25)", c: "rgba(181,107,255,.24)" },
        { a: "rgba(255,79,216,.22)", b: "rgba(78,240,255,.22)", c: "rgba(106,92,255,.22)" },
        { a: "rgba(84,255,138,.18)", b: "rgba(78,240,255,.22)", c: "rgba(181,107,255,.22)" },
      ],
    },
    light: {
      name: "light",
      vars: {
        "--bg-0": "#f4f7ff",
        "--bg-1": "#eef2ff",
        "--bg-2": "#e9eeff",
        "--text": "rgba(11, 16, 32, .92)",
        "--muted": "rgba(11, 16, 32, .68)",
      },
      gradients: [
        { a: "rgba(106,92,255,.30)", b: "rgba(78,240,255,.22)", c: "rgba(181,107,255,.20)" },
        { a: "rgba(78,240,255,.18)", b: "rgba(255,79,216,.16)", c: "rgba(106,92,255,.18)" },
      ],
    },
  };

  function applyGradientPreset(preset) {
    const root = document.documentElement;
    root.style.setProperty("--g1", `radial-gradient(1200px 600px at 12% 10%, ${preset.a}, transparent 60%)`);
    root.style.setProperty("--g2", `radial-gradient(900px 520px at 85% 20%, ${preset.b}, transparent 55%)`);
    root.style.setProperty("--g3", `radial-gradient(800px 600px at 60% 85%, ${preset.c}, transparent 55%)`);
  }

  function applyTheme(next) {
    const root = document.documentElement;
    const t = THEMES[next?.mode] ? next : { mode: "dark", gradientIndex: 0 };
    const theme = THEMES[t.mode];
    Object.entries(theme.vars).forEach(([k, v]) => root.style.setProperty(k, v));
    const gi = clamp(Number(t.gradientIndex ?? 0), 0, theme.gradients.length - 1);
    applyGradientPreset(theme.gradients[gi]);
    root.dataset.theme = theme.name;
    storage.set(THEME_KEY, { mode: theme.name, gradientIndex: gi });
    const btn = $("#themeToggle");
    if (btn) btn.setAttribute("aria-pressed", theme.name === "dark" ? "true" : "false");
  }

  /* =========================
     Language + RTL
     ========================= */
  function setLang(lang) {
    const chosen = SUPPORTED_LANGS.includes(lang) ? lang : "en";
    const dict = I18N[chosen];
    document.documentElement.lang = chosen;
    document.documentElement.dir = chosen === "ar" ? "rtl" : "ltr";
    storage.set(LANG_KEY, chosen);

    const hrefToNavKey = {
      "index.html": "home",
      "dashboard.html": "dash",
      "application.html": "apply",
      "tracking.html": "track",
      "processing.html": "processing",
      "release.html": "release",
      "users.html": "users",
    };
    const applyNavLabel = (a) => {
      const href = (a.getAttribute("href") || "").trim();
      if (href === "#contact" || href.endsWith("#contact")) {
        a.textContent = dict.nav.contact;
        return;
      }
      const file = href.split("/").pop() || "";
      const key = hrefToNavKey[file];
      if (key && dict.nav[key]) {
        a.textContent = dict.nav[key];
      }
    };
    $$(".nav__links .nav__link").forEach(applyNavLabel);
    $$(".nav__mobileInner .nav__mobileLink").forEach(applyNavLabel);

    // Auth buttons
    const loginBtn = $("#loginBtn");
    const logoutBtn = $("#logoutBtn");
    if (loginBtn) loginBtn.textContent = dict.nav.login;
    if (logoutBtn) logoutBtn.textContent = dict.nav.logout;

    // Audio buttons label
    $$(".audioBtn .audioBtn__text").forEach((s) => (s.textContent = dict.audio.play));

    // Hero
    const badge = $(".hero__badgeText");
    if (badge) badge.textContent = dict.hero.badge;
    const title = $("#heroTitle");
    if (title) {
      // Rebuild only known parts
      title.childNodes.forEach((n) => {
        // keep; we set via selectors below
      });
    }
    const titleAccent = $(".hero__titleAccent");
    if (titleAccent) titleAccent.textContent = dict.hero.titleB;
    // "Track Your Passport Journey" is the text node before accent; easiest: set using dataset placeholder span (not present),
    // so we replace by setting full text with a span wrapper.
    if (title) {
      title.innerHTML = `${dict.hero.titleA}\n            <span class="hero__titleAccent">${dict.hero.titleB}</span>`;
    }
    const sub = $("#heroSubtitle");
    if (sub) sub.textContent = dict.hero.sub;
    const ctaPortal = $("#ctaPortal");
    const ctaApply = $("#ctaApply");
    const ctaTrack = $("#ctaTrack");
    if (ctaPortal) ctaPortal.textContent = dict.hero.portalCta;
    if (ctaApply) ctaApply.textContent = dict.hero.ctaApply;
    if (ctaTrack) ctaTrack.textContent = dict.hero.ctaTrack;
    const statLabels = $$(".hero__statLabel");
    if (statLabels[0]) statLabels[0].textContent = dict.hero.stat1;
    if (statLabels[1]) statLabels[1].textContent = dict.hero.stat2;
    if (statLabels[2]) statLabels[2].textContent = dict.hero.stat3;

    // Section headers
    const setText = (sel, text) => {
      const el = $(sel);
      if (el) el.textContent = text;
    };
    setText("#featuresTitle", dict.sections.featuresTitle);
    const featuresSub = $("#features .section__subtitle");
    if (featuresSub) featuresSub.textContent = dict.sections.featuresSub;
    setText("#dashboardTitle", dict.sections.dashTitle);
    const dashSub = $("#dashboard .section__subtitle");
    if (dashSub) dashSub.textContent = dict.sections.dashSub;
    setText("#trackTitle", dict.sections.trackTitle);
    const trackSub = $("#track .section__subtitle");
    if (trackSub) trackSub.textContent = dict.sections.trackSub;
    setText("#applyTitle", dict.sections.applyTitle);
    const applySub = $("#apply .section__subtitle");
    if (applySub) applySub.textContent = dict.sections.applySub;
    setText("#smartTitle", dict.sections.smartTitle);
    const smartSub = $("#smart .section__subtitle");
    if (smartSub) smartSub.textContent = dict.sections.smartSub;
    setText("#contactTitle", dict.sections.contactTitle);
    const contactSub = $("#contact .section__subtitle");
    if (contactSub) contactSub.textContent = dict.sections.contactSub;

    // Dashboard labels
    const kpiLabels = $$(".kpi .kpi__label");
    if (kpiLabels[0]) kpiLabels[0].textContent = dict.dashboard.kpiTotal;
    if (kpiLabels[1]) kpiLabels[1].textContent = dict.dashboard.kpiProcessing;
    if (kpiLabels[2]) kpiLabels[2].textContent = dict.dashboard.kpiReady;
    const stageTitle = $("#dashboard .panel--span2 .panel__title");
    if (stageTitle) stageTitle.textContent = dict.dashboard.stageTitle;
    const activityTitle = $("#dashboard .log")?.closest(".panel")?.querySelector(".panel__title");
    if (activityTitle) activityTitle.textContent = dict.dashboard.activity;
    const auditMeta = $("#dashboard .log")?.closest(".panel")?.querySelector(".panel__meta");
    if (auditMeta) auditMeta.textContent = dict.dashboard.audit;
    const refresh = $("#refreshDashboard");
    if (refresh) refresh.textContent = dict.dashboard.refresh;
    const hint = $("#dashboard .panel--span2 .panel__hint");
    if (hint) hint.textContent = dict.dashboard.hint;

    // Tracking
    const trackPanelTitle = $("#trackingForm")?.closest(".panel")?.querySelector(".panel__title");
    const trackPanelMeta = $("#trackingForm")?.closest(".panel")?.querySelector(".panel__meta");
    if (trackPanelTitle) trackPanelTitle.textContent = dict.track.trackNow;
    if (trackPanelMeta) trackPanelMeta.textContent = dict.track.applicantView;
    const appNoLabel = $("#trackingForm label.label");
    if (appNoLabel) appNoLabel.textContent = dict.track.appNo;
    const trackBtn = $("#trackNowBtn");
    if (trackBtn) trackBtn.textContent = dict.track.trackBtn;
    const privacy = $("#trackingForm")?.closest(".panel")?.querySelector(".notice__text");
    if (privacy) privacy.textContent = dict.track.privacy;
    const resultsTitle = $("#trackingTable")?.closest(".panel")?.querySelector(".panel__title");
    if (resultsTitle) resultsTitle.textContent = dict.track.resultsTitle;

    // Apply form
    const applyTitle = $("#applicationForm")?.closest(".panel")?.querySelector(".panel__title");
    const applyMeta = $("#applicationForm")?.closest(".panel")?.querySelector(".panel__meta");
    if (applyTitle) applyTitle.textContent = dict.apply.formTitle;
    if (applyMeta) applyMeta.textContent = dict.apply.meta;
    const legend = $("#applicationForm .legend");
    if (legend) legend.textContent = dict.apply.legend;
    const labels = $$("#applicationForm .label");
    // order in HTML: Full Name, National ID, Email, Phone, Passport Type, Upload
    if (labels[0]) labels[0].textContent = dict.apply.fullName;
    if (labels[1]) labels[1].textContent = dict.apply.nationalId;
    if (labels[2]) labels[2].textContent = dict.apply.email;
    if (labels[3]) labels[3].textContent = dict.apply.phone;
    if (labels[4]) labels[4].textContent = dict.apply.passportType;
    if (labels[5]) labels[5].textContent = dict.apply.upload;
    const submitBtn = $("#submitApplicationBtn");
    const resetBtn = $("#resetApplicationBtn");
    if (submitBtn) submitBtn.textContent = dict.apply.submit;
    if (resetBtn) resetBtn.textContent = dict.apply.reset;
    const formHint = $("#applicationForm .form__hint");
    if (formHint) formHint.textContent = dict.apply.hint;
    const typeSelect = $("#passportType");
    if (typeSelect) {
      const opts = typeSelect.querySelectorAll("option");
      if (opts[0]) opts[0].textContent = dict.apply.selectType;
      if (opts[1]) opts[1].textContent = dict.apply.normal;
      if (opts[2]) opts[2].textContent = dict.apply.express;
    }

    // Smart section: AI and clear button, send button
    const aiTitle = $("#aiAssistant")?.closest(".panel")?.querySelector(".panel__title");
    if (aiTitle) aiTitle.textContent = dict.smart.aiTitle;
    const aiMeta = $("#aiAssistant")?.closest(".panel")?.querySelector(".panel__meta");
    if (aiMeta) aiMeta.textContent = dict.smart.needHelp;
    const clearBtn = $("#aiClear");
    if (clearBtn) clearBtn.textContent = dict.smart.clear;
    const aiSend = $("#aiForm button[type='submit']");
    if (aiSend) aiSend.textContent = dict.smart.send;

    // Contact section
    const supportTitle = $("#contact .contactList")?.closest(".panel")?.querySelector(".panel__title");
    const supportMeta = $("#contact .contactList")?.closest(".panel")?.querySelector(".panel__meta");
    if (supportTitle) supportTitle.textContent = dict.contact.supportTitle;
    if (supportMeta) supportMeta.textContent = dict.contact.hours;
    const sendTitle = $("#contactForm")?.closest(".panel")?.querySelector(".panel__title");
    if (sendTitle) sendTitle.textContent = dict.contact.sendTitle;
    const contactLabels = $$("#contactForm .label");
    if (contactLabels[0]) contactLabels[0].textContent = dict.contact.name;
    if (contactLabels[2]) contactLabels[2].textContent = dict.contact.message;
    const contactSend = $("#contactForm button[type='submit']");
    if (contactSend) contactSend.textContent = dict.contact.send;

    // Re-render tracking (so stages/status strings update)
    const lastTracked = storage.get("npats_last_track", "");
    if (lastTracked) renderTracking(lastTracked);
  }

  /* =========================
     Mobile menu
     ========================= */
  function setupMobileMenu() {
    const toggle = $("#navToggle");
    const menu = $("#mobileMenu");
    if (!toggle || !menu) return;

    const open = () => {
      menu.hidden = false;
      toggle.setAttribute("aria-expanded", "true");
      toggle.setAttribute("aria-label", "Close menu");
      // Focus first link
      focusRing(menu.querySelector("a,button"));
    };
    const close = () => {
      menu.hidden = true;
      toggle.setAttribute("aria-expanded", "false");
      toggle.setAttribute("aria-label", "Open menu");
    };

    toggle.addEventListener("click", () => (menu.hidden ? open() : close()));
    menu.addEventListener("click", (e) => {
      const a = e.target.closest("a");
      if (a) close();
    });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !menu.hidden) close();
    });
    document.addEventListener("click", (e) => {
      if (menu.hidden) return;
      if (e.target.closest("#mobileMenu") || e.target.closest("#navToggle")) return;
      close();
    });
  }

  /* =========================
     Dashboard simulation
     ========================= */
  const dashboardState = {
    total: 12480,
    processing: 3106,
    ready: 642,
    stages: { doc: 72, bio: 54, bg: 36 },
  };

  function animateNumber(el, from, to, ms = 520) {
    if (!el) return;
    const t0 = performance.now();
    const step = (t) => {
      const p = clamp((t - t0) / ms, 0, 1);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmtInt(lerp(from, to, eased));
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  function updateDashboardUI() {
    const totalEl = $("#kpiTotal");
    const procEl = $("#kpiProcessing");
    const readyEl = $("#kpiReady");
    if (totalEl) animateNumber(totalEl, Number(totalEl.textContent.replace(/,/g, "")) || dashboardState.total, dashboardState.total);
    if (procEl) animateNumber(procEl, Number(procEl.textContent.replace(/,/g, "")) || dashboardState.processing, dashboardState.processing);
    if (readyEl) animateNumber(readyEl, Number(readyEl.textContent.replace(/,/g, "")) || dashboardState.ready, dashboardState.ready);

    const fills = $$(".progressBar__fill");
    if (fills[0]) {
      fills[0].style.width = `${dashboardState.stages.doc}%`;
      fills[0].parentElement?.setAttribute("aria-valuenow", String(dashboardState.stages.doc));
      fills[0].closest(".progressItem")?.querySelector(".progressItem__value")?.replaceChildren(document.createTextNode(`${dashboardState.stages.doc}%`));
    }
    if (fills[1]) {
      fills[1].style.width = `${dashboardState.stages.bio}%`;
      fills[1].parentElement?.setAttribute("aria-valuenow", String(dashboardState.stages.bio));
      fills[1].closest(".progressItem")?.querySelector(".progressItem__value")?.replaceChildren(document.createTextNode(`${dashboardState.stages.bio}%`));
    }
    if (fills[2]) {
      fills[2].style.width = `${dashboardState.stages.bg}%`;
      fills[2].parentElement?.setAttribute("aria-valuenow", String(dashboardState.stages.bg));
      fills[2].closest(".progressItem")?.querySelector(".progressItem__value")?.replaceChildren(document.createTextNode(`${dashboardState.stages.bg}%`));
    }

    const sync = $("#syncTime");
    if (sync) {
      const d = new Date();
      sync.textContent = d.toTimeString().slice(0, 5);
      sync.setAttribute("datetime", d.toISOString());
    }
  }

  function simulateDashboardTick() {
    // small fluctuations
    const deltaTotal = Math.round(8 + Math.random() * 30);
    dashboardState.total += deltaTotal;
    dashboardState.processing = clamp(dashboardState.processing + Math.round(-25 + Math.random() * 60), 0, dashboardState.total);
    dashboardState.ready = clamp(dashboardState.ready + Math.round(-6 + Math.random() * 18), 0, dashboardState.total);

    // stage progression simulation
    const bump = () => Math.round(-6 + Math.random() * 12);
    dashboardState.stages.doc = clamp(dashboardState.stages.doc + bump(), 12, 98);
    dashboardState.stages.bio = clamp(dashboardState.stages.bio + bump(), 8, 95);
    dashboardState.stages.bg = clamp(dashboardState.stages.bg + bump(), 4, 92);

    updateDashboardUI();
  }

  function setupDashboard() {
    updateDashboardUI();
    setInterval(simulateDashboardTick, 10_000);
    $("#refreshDashboard")?.addEventListener("click", simulateDashboardTick);
  }

  /* =========================
     Tracking renderer (table + timeline)
     ========================= */
  function buildStatus(appNo) {
    const r = hashSeed(appNo);
    // choose a current stage index (1..6)
    const currentIdx = clamp(Math.floor(r * 6) + 1, 1, 6);
    const rejected = r > 0.88;
    const statuses = [];
    for (let i = 0; i < 7; i++) {
      if (i < currentIdx) statuses.push("Completed");
      else if (i === currentIdx) statuses.push(rejected ? "Rejected" : "In-progress");
      else statuses.push("Pending");
    }
    // if rejected, stop after that stage
    if (rejected) {
      for (let i = currentIdx + 1; i < 7; i++) statuses[i] = "Pending";
    }
    // dates
    const base = new Date();
    base.setDate(base.getDate() - (8 + Math.floor(r * 8)));
    const dates = statuses.map((st, i) => {
      if (st === "Pending") return "—";
      const d = new Date(base);
      d.setDate(base.getDate() + i);
      return d.toISOString().slice(0, 10);
    });
    return { statuses, dates, currentIdx, rejected };
  }

  function renderTracking(appNo) {
    if (!appNo) return;
    const resultsPanel = $("#trackingResults");
    if (resultsPanel) {
      resultsPanel.hidden = false;
    }
    const lang = storage.get(LANG_KEY, "en");
    const dict = I18N[SUPPORTED_LANGS.includes(lang) ? lang : "en"];
    const stages = dict.stages;

    storage.set("npats_last_track", appNo);
    const meta = $("#trackingResultMeta");
    if (meta) meta.textContent = appNo;

    const { statuses, dates, currentIdx } = buildStatus(appNo);

    // Table
    const table = $("#trackingTable");
    if (table) {
      const tbody = table.querySelector("tbody");
      if (tbody) {
        tbody.innerHTML = "";
        for (let i = 0; i < stages.length; i++) {
          const tr = document.createElement("tr");
          const tdStage = document.createElement("td");
          tdStage.textContent = stages[i];
          const tdStatus = document.createElement("td");
          const badge = document.createElement("span");
          const st = statuses[i];
          badge.className =
            st === "Completed"
              ? "badge badge--success"
              : st === "In-progress"
              ? "badge badge--info"
              : st === "Rejected"
              ? "badge badge--muted"
              : "badge badge--muted";
          badge.textContent = dict.statuses[st] ?? st;
          tdStatus.appendChild(badge);
          const tdDate = document.createElement("td");
          tdDate.className = "mono";
          tdDate.textContent = dates[i];
          tr.append(tdStage, tdStatus, tdDate);
          tbody.appendChild(tr);
        }
      }
    }

    // Timeline
    const timeline = $("#track .timeline");
    if (timeline) {
      timeline.innerHTML = "";
      for (let i = 0; i < stages.length; i++) {
        const node = document.createElement("div");
        node.className = "timeline__node";
        const st = statuses[i];
        const state =
          st === "Completed" ? "done" : st === "In-progress" ? "active" : st === "Rejected" ? "rejected" : "todo";
        node.dataset.state = state;

        const dot = document.createElement("div");
        dot.className = "timeline__dot";
        dot.setAttribute("aria-hidden", "true");

        const content = document.createElement("div");
        content.className = "timeline__content";

        const title = document.createElement("div");
        title.className = "timeline__title";
        title.textContent = stages[i];

        const meta = document.createElement("div");
        meta.className = "timeline__meta mono";
        meta.textContent = st === "Pending" ? dict.statuses.Pending : dates[i];

        content.append(title, meta);
        node.append(dot, content);
        timeline.appendChild(node);

        if (i === currentIdx) node.scrollIntoView({ block: "nearest", behavior: "smooth" });
      }
    }
  }

  function setupTracking() {
    const form = $("#trackingForm");
    const input = $("#applicationNumber");
    if (!form || !input) return;

    // chips
    $$(".chip[data-fill]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const v = btn.getAttribute("data-fill") || "";
        input.value = v;
        renderTracking(v);
      });
    });

    // submit
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      const v = input.value.trim();
      if (!v) return;
      renderTracking(v);
    });

    // auto render last tracked
    const last = storage.get("npats_last_track", "");
    if (last) {
      input.value = last;
      renderTracking(last);
    }
  }

  /* =========================
     Notifications rotation
     ========================= */
  const notifPool = [
    { icon: "✦", title: { en: "Ready for Collection", fr: "Prêt à retirer", ar: "جاهز للاستلام" }, text: { en: "Your passport is ready. Bring your ID for collection.", fr: "Votre passeport est prêt. Apportez votre pièce d’identité.", ar: "جوازك جاهز. أحضر هويتك للاستلام." } },
    { icon: "⟠", title: { en: "Verification Update", fr: "Mise à jour de vérification", ar: "تحديث التحقق" }, text: { en: "Document verification is in progress.", fr: "Vérification des documents en cours.", ar: "التحقق من المستندات قيد التنفيذ." } },
    { icon: "⧉", title: { en: "Application Submitted", fr: "Demande soumise", ar: "تم تقديم الطلب" }, text: { en: "Application number generated and stored securely.", fr: "Numéro généré et enregistré en sécurité.", ar: "تم إنشاء رقم الطلب وحفظه بأمان." } },
    { icon: "⚡", title: { en: "Biometrics Scheduled", fr: "Biométrie planifiée", ar: "تمت جدولة القياسات الحيوية" }, text: { en: "A biometric slot is available. Check your appointment.", fr: "Un créneau biométrique est disponible.", ar: "يوجد موعد متاح للقياسات الحيوية." } },
    { icon: "⌁", title: { en: "Tracking Viewed", fr: "Suivi consulté", ar: "تم عرض التتبع" }, text: { en: "Your tracking view is updated with the latest stage.", fr: "Votre suivi est à jour.", ar: "تم تحديث التتبع بآخر مرحلة." } },
  ];

  function createNotif({ icon, title, text }, lang) {
    const wrap = document.createElement("div");
    wrap.className = "notif notif--enter notif--active";
    wrap.setAttribute("role", "listitem");

    const ic = document.createElement("div");
    ic.className = "notif__icon";
    ic.setAttribute("aria-hidden", "true");
    ic.textContent = icon;

    const body = document.createElement("div");
    body.className = "notif__body";
    const t = document.createElement("div");
    t.className = "notif__title";
    t.textContent = title[lang] || title.en;
    const p = document.createElement("div");
    p.className = "notif__text muted";
    p.textContent = text[lang] || text.en;
    body.append(t, p);

    const time = document.createElement("time");
    time.className = "notif__time mono";
    const d = new Date();
    time.dateTime = d.toISOString();
    time.textContent = d.toTimeString().slice(0, 5);

    wrap.append(ic, body, time);
    return wrap;
  }

  function setupNotifications() {
    const stack = $("#smart .notifStack");
    if (!stack) return;
    let idx = 0;

    const tick = () => {
      const lang = storage.get(LANG_KEY, "en");
      const item = notifPool[idx % notifPool.length];
      idx++;
      const node = createNotif(item, SUPPORTED_LANGS.includes(lang) ? lang : "en");
      // deactivate existing active
      $$(".notif--active", stack).forEach((n) => n.classList.remove("notif--active"));
      stack.prepend(node);

      // keep max 3
      const children = Array.from(stack.children);
      if (children.length > 3) {
        const last = children[children.length - 1];
        last.classList.add("notif--exit");
        last.addEventListener("animationend", () => last.remove(), { once: true });
      }
      node.addEventListener("animationend", () => node.classList.remove("notif--enter"), { once: true });
    };

    // initial refresh (make sure the top glows)
    tick();
    setInterval(tick, 7_000);
  }

  /* =========================
     AI Assistant (mock)
     ========================= */
  function mockAI(prompt, lang) {
    const p = prompt.toLowerCase();
    const pack = {
      en: {
        base: "Here’s what I found in the NPATS flow:",
        bg: "Background Check verifies identity and eligibility using authorized systems. If it’s in-progress, no action is required unless contacted.",
        docs: "Document Verification checks the accuracy and authenticity of submitted information. Ensure your details match your national ID.",
        biom: "Biometric Capture is where photo/fingerprints are collected at an authorized center.",
        eta: "Typical processing varies by workload and passport type. Express requests may complete earlier.",
        fallback: "Ask me about stages, required details, or what a status means.",
      },
      fr: {
        base: "Voici ce que j’ai trouvé dans le flux NPATS :",
        bg: "Le contrôle d’antécédents vérifie l’identité et l’éligibilité via des systèmes autorisés.",
        docs: "La vérification des documents valide l’exactitude des informations. Assurez-vous que tout correspond à votre ID.",
        biom: "La biométrie correspond à la collecte de photo/empreintes dans un centre autorisé.",
        eta: "Les délais varient selon la charge et le type. Les demandes express peuvent être plus rapides.",
        fallback: "Demandez-moi la signification d’une étape ou d’un statut.",
      },
      ar: {
        base: "إليك ما وجدته في سير عمل NPATS:",
        bg: "فحص الخلفية يتحقق من الهوية والأهلية عبر أنظمة معتمدة.",
        docs: "التحقق من المستندات يراجع دقة المعلومات. تأكد من مطابقة بياناتك لهويتك.",
        biom: "القياسات الحيوية هي جمع الصورة/البصمات في مركز معتمد.",
        eta: "المدة تختلف حسب الضغط ونوع الطلب. الطلب المستعجل قد يكتمل أسرع.",
        fallback: "اسألني عن معنى مرحلة أو حالة معينة.",
      },
    };

    const d = pack[lang] || pack.en;
    let extra = d.fallback;
    if (p.includes("background") || p.includes("antéc") || p.includes("الخلف")) extra = d.bg;
    else if (p.includes("document") || p.includes("doc") || p.includes("مستند")) extra = d.docs;
    else if (p.includes("biometric") || p.includes("bio") || p.includes("حيو")) extra = d.biom;
    else if (p.includes("how long") || p.includes("eta") || p.includes("combien") || p.includes("متى")) extra = d.eta;
    return `${d.base}\n\n${extra}`;
  }

  function assistantAppend(role, content, { badge = null, neon = false, isTyping = false } = {}) {
    const wrap = $("#aiAssistant");
    if (!wrap) return null;
    const msg = document.createElement("div");
    msg.className = `assistant__msg ${role}`;

    if (badge) {
      const b = document.createElement("span");
      b.className = `assistant__badge${neon ? " assistant__badge--neon" : ""}`;
      b.textContent = badge;
      msg.appendChild(b);
    }

    const text = document.createElement("span");
    text.className = "assistant__text";
    if (isTyping) {
      const dots = document.createElement("span");
      dots.className = "typingDots";
      dots.setAttribute("aria-label", "Typing");
      dots.innerHTML = "<span></span><span></span><span></span>";
      text.appendChild(dots);
    } else {
      text.textContent = content;
    }
    msg.appendChild(text);

    // Insert before the input row (keep form at bottom)
    const form = $("#aiForm");
    if (form && form.parentElement === wrap) {
      wrap.insertBefore(msg, form);
    } else {
      wrap.appendChild(msg);
    }
    msg.scrollIntoView({ block: "nearest", behavior: "smooth" });
    return msg;
  }

  async function typeText(el, fullText, speed = 14) {
    if (!el) return;
    el.textContent = "";
    for (let i = 0; i < fullText.length; i++) {
      el.textContent += fullText[i];
      // natural pauses
      const c = fullText[i];
      const pause = c === "\n" ? 180 : c === "." || c === "!" || c === "؟" ? 80 : 0;
      await sleep(speed + pause);
    }
  }

  function setupAssistant() {
    const form = $("#aiForm");
    const input = $("#aiPrompt");
    const clear = $("#aiClear");
    const wrap = $("#aiAssistant");
    if (!form || !input || !wrap) return;

    clear?.addEventListener("click", () => {
      // Keep one system message
      wrap.querySelectorAll(".assistant__msg").forEach((n) => n.remove());
      const lang = storage.get(LANG_KEY, "en");
      const sysText =
        lang === "fr"
          ? "Posez une question sur les étapes, documents ou délais."
          : lang === "ar"
          ? "اسأل عن المراحل أو المستندات أو المدة."
          : "Ask anything about stages, documents, or timelines.";
      assistantAppend("assistant__msg--system", sysText, { badge: "NPATS" });
      input.value = "";
      input.focus();
    });

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const prompt = input.value.trim();
      if (!prompt) return;
      input.value = "";

      assistantAppend("assistant__msg--user", prompt, { badge: null });
      const typingMsg = assistantAppend("assistant__msg--bot", "", { badge: "AI", neon: true, isTyping: true });
      await sleep(450 + Math.random() * 350);

      const lang = storage.get(LANG_KEY, "en");
      const reply = mockAI(prompt, SUPPORTED_LANGS.includes(lang) ? lang : "en");

      // Replace typing dots with typed text
      const textEl = typingMsg?.querySelector(".assistant__text");
      if (textEl) {
        textEl.textContent = "";
        await typeText(textEl, reply, 10);
      }
    });
  }

  /* =========================
     Audio narration (Web Speech API)
     ========================= */
  let currentUtterance = null;

  function stopSpeech() {
    if (!("speechSynthesis" in window)) return;
    window.speechSynthesis.cancel();
    currentUtterance = null;
    $$(".is-speaking").forEach((n) => n.classList.remove("is-speaking"));
    const lang = storage.get(LANG_KEY, "en");
    const dict = I18N[lang] || I18N.en;
    $$(".audioBtn .audioBtn__text").forEach((s) => (s.textContent = dict.audio.play));
  }

  function guessVoice(lang) {
    const voices = window.speechSynthesis?.getVoices?.() || [];
    if (!voices.length) return null;
    const wants = lang === "fr" ? ["fr", "fr-"] : lang === "ar" ? ["ar", "ar-"] : ["en", "en-"];
    return voices.find((v) => wants.some((p) => v.lang?.toLowerCase?.().startsWith(p))) || voices[0] || null;
  }

  function speakText(text, { lang = "en", onStart, onEnd } = {}) {
    if (!("speechSynthesis" in window) || !("SpeechSynthesisUtterance" in window)) return;
    stopSpeech();
    const u = new SpeechSynthesisUtterance(text);
    u.lang = lang === "ar" ? "ar" : lang === "fr" ? "fr-FR" : "en-US";
    u.rate = lang === "ar" ? 0.95 : 1.0;
    u.pitch = 1.0;
    const v = guessVoice(lang);
    if (v) u.voice = v;
    u.onstart = () => onStart?.();
    u.onend = () => onEnd?.();
    u.onerror = () => onEnd?.();
    currentUtterance = u;
    window.speechSynthesis.speak(u);
  }

  function sectionNarration(sectionEl, lang) {
    const h = sectionEl.querySelector("h1,h2,h3");
    const p = sectionEl.querySelector("p");
    const title = h?.textContent?.trim() || "NPATS";
    const body = p?.textContent?.trim() || "";
    return `${title}. ${body}`;
  }

  function setupAudioButtons() {
    $$(".audioBtn").forEach((btn) => {
      btn.addEventListener("click", () => {
        const targetSel = btn.getAttribute("data-audio-target");
        const section = targetSel ? $(targetSel) : null;
        if (!section) return;

        const lang = storage.get(LANG_KEY, "en");
        const dict = I18N[lang] || I18N.en;

        // Toggle behavior: if speaking, stop
        if (window.speechSynthesis?.speaking) {
          stopSpeech();
          return;
        }

        const text = sectionNarration(section, lang);
        section.classList.add("is-speaking");
        section.scrollIntoView({ behavior: "smooth", block: "start" });

        // Focus the heading for keyboard users
        const heading = section.querySelector("h1,h2,h3");
        if (heading) focusRing(heading);

        // Update labels to "Stop audio" while playing
        btn.querySelector(".audioBtn__text") && (btn.querySelector(".audioBtn__text").textContent = dict.audio.stop);

        speakText(text, {
          lang,
          onEnd: () => {
            section.classList.remove("is-speaking");
            btn.querySelector(".audioBtn__text") && (btn.querySelector(".audioBtn__text").textContent = dict.audio.play);
          },
        });
      });
    });

    // Keep voices list warm (some browsers require this)
    if ("speechSynthesis" in window) {
      window.speechSynthesis.onvoiceschanged = () => {};
    }
  }

  /* =========================
     Application form validation + image preview
     ========================= */
  function setupFormValidation() {
    const form = $("#applicationForm");
    if (!form) return;

    const fullName = $("#fullName");
    const nationalId = $("#nationalId");
    const email = $("#email");
    const phone = $("#phone");
    const passportType = $("#passportType");
    const upload = $("#photoUpload");
    const preview = $("#filePreview");

    const validators = [
      {
        el: fullName,
        ok: (v) => v.trim().split(/\s+/).length >= 2 && v.trim().length >= 4,
        key: "invalidName",
      },
      {
        el: nationalId,
        ok: (v) => v.trim().length >= 6,
        key: "invalidId",
      },
      {
        el: email,
        ok: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()),
        key: "invalidEmail",
      },
      {
        el: phone,
        ok: (v) => /^[+()\-\s\d]{7,}$/.test(v.trim()),
        key: "invalidPhone",
      },
      {
        el: passportType,
        ok: (v) => !!v && v !== "",
        key: "invalidType",
      },
    ];

    const setInvalid = (el, isBad) => {
      if (!el) return;
      el.classList.toggle("is-invalid", isBad);
      el.setAttribute("aria-invalid", isBad ? "true" : "false");
    };

    const firstInvalid = () => validators.find((v) => v.el && !v.ok(v.el.value));

    const speakInvalid = () => {
      const lang = storage.get(LANG_KEY, "en");
      const dict = I18N[lang] || I18N.en;
      speakText(dict.audioHints.invalid, { lang });
    };

    validators.forEach(({ el, ok }) => {
      if (!el) return;
      el.addEventListener("input", () => setInvalid(el, !ok(el.value)));
      el.addEventListener("blur", () => setInvalid(el, !ok(el.value)));
    });

    form.addEventListener("submit", (e) => {
      e.preventDefault();
      const lang = storage.get(LANG_KEY, "en");
      const dict = I18N[lang] || I18N.en;
      let badCount = 0;
      validators.forEach(({ el, ok }) => {
        if (!el) return;
        const bad = !ok(el.value);
        setInvalid(el, bad);
        if (bad) badCount++;
      });

      if (badCount > 0) {
        const inv = firstInvalid();
        focusRing(inv?.el);
        // audio feedback
        speakInvalid();
        return;
      }

      // UI-only success pulse
      const btn = $("#submitApplicationBtn");
      if (btn) {
        btn.textContent = lang === "fr" ? "Envoyé (UI)" : lang === "ar" ? "تم الإرسال (واجهة)" : "Submitted (UI)";
        setTimeout(() => (btn.textContent = dict.apply.submit), 1800);
      }
      form.reset();
      $$(".is-invalid", form).forEach((n) => n.classList.remove("is-invalid"));
      if (preview) preview.innerHTML = "";
    });

    // Image preview
    upload?.addEventListener("change", () => {
      if (!preview) return;
      preview.innerHTML = "";
      const file = upload.files?.[0];
      if (!file) return;

      const img = document.createElement("img");
      img.className = "filePreview__img";
      img.alt = "Applicant image preview";
      img.loading = "lazy";
      img.decoding = "async";

      const meta = document.createElement("div");
      meta.className = "filePreview__meta mono";
      meta.textContent = `${file.name} · ${Math.round(file.size / 1024)} KB`;

      const url = URL.createObjectURL(file);
      img.src = url;
      img.addEventListener("load", () => URL.revokeObjectURL(url), { once: true });

      preview.append(img, meta);
    });
  }

  /* =========================
     Pointer glow tracking on hover cards
     ========================= */
  function setupCardGlow() {
    $$(".card--hover").forEach((card) => {
      card.addEventListener("pointermove", (e) => {
        const r = card.getBoundingClientRect();
        const mx = ((e.clientX - r.left) / r.width) * 100;
        const my = ((e.clientY - r.top) / r.height) * 100;
        card.style.setProperty("--mx", `${mx}%`);
        card.style.setProperty("--my", `${my}%`);
      });
    });
  }

  /* =========================
     Language selector
     ========================= */
  function setupLangSelector() {
    const select = $("#langSelect");
    if (!select) return;
    const current = storage.get(LANG_KEY, "en");
    select.value = SUPPORTED_LANGS.includes(current) ? current : "en";
    select.addEventListener("change", () => setLang(select.value));
  }

  /* =========================
     Theme toggle
     ========================= */
  function setupThemeToggle() {
    const btn = $("#themeToggle");
    if (!btn) return;
    btn.addEventListener("click", () => {
      const current = storage.get(THEME_KEY, { mode: "dark", gradientIndex: 0 });
      const nextMode = current.mode === "dark" ? "light" : "dark";
      const theme = THEMES[nextMode];
      const nextGradientIndex = Math.floor(Math.random() * theme.gradients.length);
      applyTheme({ mode: nextMode, gradientIndex: nextGradientIndex });
    });
  }

  /* =========================
     Global: year
     ========================= */
  function setupYear() {
    const y = $("#year");
    if (y) y.textContent = String(new Date().getFullYear());
  }

  /* =========================
     Init
     ========================= */
  function init() {
    // Theme
    const savedTheme = storage.get(THEME_KEY, null);
    applyTheme(savedTheme || { mode: "dark", gradientIndex: 0 });

    // Lang
    const savedLang = storage.get(LANG_KEY, "en");
    setLang(savedLang);
    setupLangSelector();

    // Core UI
    setupMobileMenu();
    setupThemeToggle();
    setupDashboard();
    setupTracking();
    setupNotifications();
    setupAssistant();
    setupAudioButtons();
    setupFormValidation();
    setupCardGlow();
    setupYear();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();

