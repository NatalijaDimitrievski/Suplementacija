
$(document).ready(function () {
  var emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

  $("#forma-registracija").on("submit", function (e) {
    var imeValue = $("#ime").val().trim();
    var prezimeValue = $("#prezime").val().trim();
    var emailValue = $("#email").val().trim();
    var lozValue = $("#reg-loz").val().trim();
    var loz2Value = $("#reg-loz2").val().trim();

    var greske = [];
    var deoImenaRegex = /^[A-ZČĆŽŠĐ][a-zčćžšđ]{2,}$/;
    var lozinkaRegex = /^[\S]{6,50}$/;

    if (!deoImenaRegex.test(imeValue)) {
      greske.push("Ime mora imati početno veliko slovo, bar 3 slova.");
    }
    if (!deoImenaRegex.test(prezimeValue)) {
      greske.push("Prezime mora imati početno veliko slovo, bar 3 slova.");
    }
    if (!emailRegex.test(emailValue)) {
      greske.push("Email adresa nije ispravna.");
    }
    if (!lozinkaRegex.test(lozValue)) {
      greske.push("Lozinka: 6–50 znakova, bez razmaka.");
    }
    if (lozValue !== loz2Value) {
      greske.push("Lozinke se ne poklapaju.");
    }

    if (greske.length > 0) {
      e.preventDefault();
      $("#greske-registracija").html(greske.join("<br>")).css("color", "red");
    } else {
      $("#greske-registracija").html("");
    }
  });

  $("#forma-prijava").on("submit", function (e) {
    var emailValue = ($("#prijava-email").val() || "").trim();
    var lozValue = ($("#prijava-lozinka").val() || "").trim();
    var greske = [];

    if (!emailRegex.test(emailValue)) {
      greske.push("Unesi ispravan e-mail.");
    }
    if (lozValue.length < 1) {
      greske.push("Unesi lozinku.");
    }

    if (greske.length > 0) {
      e.preventDefault();
      $("#greske-prijava").html(greske.join("<br>")).css("color", "red");
    } else {
      $("#greske-prijava").html("");
    }
  });

  $("#forma-kontakt").on("submit", function (e) {
    var imeValue = $("#kontakt-ime").val().trim();
    var prezimeValue = ($("#kontakt-prezime").val() || "").trim();
    var emailValue = ($("#kontakt-email").val() || "").trim();
    var porukaValue = $("#kontakt-poruka").val().trim();

    var greske = [];
    var imeLen = imeValue.length;
    if (imeLen < 2 || imeLen > 100) {
      greske.push("Ime: od 2 do 100 znakova.");
    }
    var prezLen = prezimeValue.length;
    if (prezLen < 2 || prezLen > 100) {
      greske.push("Prezime: od 2 do 100 znakova.");
    }
    if (!emailRegex.test(emailValue)) {
      greske.push("Unesi ispravnu e-adresu.");
    }
    var plen = porukaValue.length;
    if (plen < 10) {
      greske.push("Poruka mora imati bar 10 znakova.");
    } else if (plen > 4000) {
      greske.push("Poruka je predugačka (najviše 4000 znakova).");
    }

    if (greske.length > 0) {
      e.preventDefault();
      $("#greske-kontakt").html(greske.join("<br>")).css("color", "red");
    } else {
      $("#greske-kontakt").html("");
    }
  });

  if (typeof window.SUPLEMENTI !== "undefined") {
    korpaInit();
  }
});

var KORPA_KEY = "suplementacija_korpa";
var KORPA_MIN = 1;
var KORPA_MAX = 5;
var korpaProizvodi = [];

function korpaPrikaziToast(poruka, tip) {
  var toast = document.createElement("div");
  toast.className = "shop-toast shop-toast-" + (tip === "warn" ? "warn" : "success");
  toast.textContent = poruka;
  document.body.appendChild(toast);
  requestAnimationFrame(function () {
    toast.classList.add("show");
  });
  setTimeout(function () {
    toast.classList.remove("show");
    setTimeout(function () {
      toast.remove();
    }, 220);
  }, 1800);
}

function korpaCenaTekst(n) {
  return n.toFixed(2).replace(".", ",");
}

function korpaUzmi() {
  var s = localStorage.getItem(KORPA_KEY);
  if (!s) return [];
  try {
    return JSON.parse(s);
  } catch (e) {
    return [];
  }
}

function korpaSacuvaj(niz) {
  localStorage.setItem(KORPA_KEY, JSON.stringify(niz));
}

function korpaInicijalizuj() {
  if (!localStorage.getItem(KORPA_KEY)) {
    korpaSacuvaj([]);
  }
}

function korpaNadjiProizvod(id) {
  for (var i = 0; i < korpaProizvodi.length; i++) {
    if (korpaProizvodi[i].id === id) return korpaProizvodi[i];
  }
  return null;
}

function korpaDodaj(productId) {
  if (!window.SUPLEMENTI || !window.SUPLEMENTI.loggedIn) {
    korpaPrikaziToast("Morate se ulogovati da biste mogli da dodate proizvod u korpu.", "warn");
    return;
  }
  var korpa = korpaUzmi();
  var stavka = null;
  for (var i = 0; i < korpa.length; i++) {
    if (korpa[i].productId === productId) {
      stavka = korpa[i];
      break;
    }
  }
  if (stavka) {
    if (stavka.quantity >= KORPA_MAX) {
      korpaRender();
      korpaPrikaziToast("Maksimalna količina po proizvodu je 5.", "warn");
      return;
    }
    stavka.quantity += 1;
  } else {
    korpa.push({ productId: productId, quantity: 1 });
  }
  korpaSacuvaj(korpa);
  korpaRender();
  korpaPrikaziToast("Proizvod je dodat u korpu.", "success");
}

function korpaPromeniKolicinu(productId, delta) {
  var korpa = korpaUzmi();
  var stavka = null;
  for (var i = 0; i < korpa.length; i++) {
    if (korpa[i].productId === productId) {
      stavka = korpa[i];
      break;
    }
  }
  if (!stavka) return;
  var sledeca = stavka.quantity + delta;
  if (sledeca < KORPA_MIN) {
    korpaRender();
    korpaPrikaziToast("Količina ne može biti manja od 1.", "warn");
    return;
  }
  if (sledeca > KORPA_MAX) {
    korpaRender();
    korpaPrikaziToast("Maksimalna količina po proizvodu je 5.", "warn");
    return;
  }
  stavka.quantity = sledeca;
  korpaSacuvaj(korpa);
  korpaRender();
}

function korpaUkloni(productId) {
  var korpa = korpaUzmi();
  var sledeci = [];
  for (var i = 0; i < korpa.length; i++) {
    if (korpa[i].productId !== productId) sledeci.push(korpa[i]);
  }
  korpaSacuvaj(sledeci);
  korpaRender();
}

function korpaRender() {
  var korpa = korpaUzmi();
  var ukupnoKom = 0;
  for (var i = 0; i < korpa.length; i++) ukupnoKom += korpa[i].quantity;
  var $cc = $("#cartCount");
  if ($cc.length) $cc.text(ukupnoKom);

  var $reg = $("#cartRegion");
  if (!$reg.length) return;

  if (korpa.length === 0) {
    $reg.html('<p class="p-3 mb-0 text-secondary">Korpa je prazna.</p>');
    return;
  }

  var ukupnoRsd = 0;
  var redovi = "";
  for (var j = 0; j < korpa.length; j++) {
    var item = korpa[j];
    var p = korpaNadjiProizvod(item.productId);
    if (!p) continue;
    var red = p.price * item.quantity;
    ukupnoRsd += red;
    var minD = item.quantity <= KORPA_MIN ? " disabled" : "";
    var plusD = item.quantity >= KORPA_MAX ? " disabled" : "";
    redovi +=
      "<tr>" +
      "<td>" +
      $("<div>").text(p.name).html() +
      "</td>" +
      '<td class="text-end">' +
      korpaCenaTekst(p.price) +
      "</td>" +
      '<td class="text-center"><div class="d-inline-flex align-items-center gap-1">' +
      '<button type="button" class="btn btn-sm btn-outline-secondary btn-qty-minus" data-id="' +
      p.id +
      '"' +
      minD +
      ">-</button>" +
      "<span>" +
      item.quantity +
      "</span>" +
      '<button type="button" class="btn btn-sm btn-outline-secondary btn-qty-plus" data-id="' +
      p.id +
      '"' +
      plusD +
      ">+</button>" +
      "</div></td>" +
      '<td class="text-end">' +
      korpaCenaTekst(red) +
      "</td>" +
      '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-item" data-id="' +
      p.id +
      '">×</button></td></tr>';
  }

  var html =
    '<div class="table-responsive"><table class="table table-sm table-dark align-middle mb-0">' +
    "<thead><tr><th>Proizvod</th><th class='text-end'>Cena</th><th class='text-center'>Kol.</th><th class='text-end'>Ukupno</th><th></th></tr></thead><tbody>" +
    redovi +
    "</tbody><tfoot><tr><th colspan='3'>Za plaćanje</th><th class='text-end'>" +
    korpaCenaTekst(ukupnoRsd) +
    " RSD</th><th></th></tr></tfoot></table></div>";
  $reg.html(html);
}

function korpaInit() {
  korpaProizvodi = window.SUPLEMENTI.products || [];
  korpaInicijalizuj();
  korpaRender();

  $(document).on("click", ".btn-add-to-cart", function () {
    korpaDodaj(Number($(this).data("id")));
  });
  $(document).on("click", ".btn-qty-minus", function () {
    korpaPromeniKolicinu(Number($(this).data("id")), -1);
  });
  $(document).on("click", ".btn-qty-plus", function () {
    korpaPromeniKolicinu(Number($(this).data("id")), 1);
  });
  $(document).on("click", ".btn-remove-item", function () {
    korpaUkloni(Number($(this).data("id")));
  });
  $("#btnClearCart").on("click", function () {
    korpaSacuvaj([]);
    korpaRender();
  });
}
