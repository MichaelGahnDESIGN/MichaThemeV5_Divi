#!/usr/bin/env python3
"""Baut die Divi 5 Vorlagen nach michachildv5/vorlagen/. Aufruf: python3 tools/vorlagen_bauen.py"""
import json
from pathlib import Path

ZIEL = Path(__file__).resolve().parent.parent / "michachildv5" / "vorlagen"
VERSION = "5.16.0"

BG, FLAECHE, TEXT, LEISE = "var(--mc5-bg)", "var(--mc5-flaeche)", "var(--mc5-text)", "var(--mc5-leise)"
ROT, AUF_ROT = "var(--mc5-rot)", "var(--mc5-auf-rot)"


def d(wert, **weitere):  # Divi Wert je Bildschirm
    return {"desktop": {"value": wert}, **{k: {"value": v} for k, v in weitere.items()}}


def block(name, attrs, *kinder):
    # so speichert WordPress Block JSON auch selbst
    roh = json.dumps({**attrs, "builderVersion": VERSION}, ensure_ascii=False, separators=(",", ":"))
    for alt, neu in (("--", "\\u002d\\u002d"), ("<", "\\u003c"), (">", "\\u003e"), ("&", "\\u0026"), ('\\"', "\\u0022")):
        roh = roh.replace(alt, neu)
    if not kinder:
        return f"<!-- wp:divi/{name} {roh} /-->\n"
    return f"<!-- wp:divi/{name} {roh} -->\n{''.join(kinder)}<!-- /wp:divi/{name} -->\n"


def abschnitt(titel, farbe, innen, *zeilen):
    return block("section", {"module": {
        "meta": {"adminLabel": d(f"MC5 {titel}")},
        "decoration": {
            "background": d({"color": farbe}),
            "spacing": d({"padding": {"top": innen, "bottom": innen, "syncVertical": "on"}}),
        }}}, *zeilen)


def menue(mitte=False):
    modul = {"decoration": {"background": d({"color": FLAECHE})}}
    if mitte:
        modul["advanced"] = {"text": {"text": d({"orientation": "center"})}}
    return block("menu", {
        "menu": {"decoration": {"font": {"font": d({"color": TEXT})}}},
        "hamburgerMenuIcon": {"decoration": {"font": {"font": d({"color": TEXT})}}},
        "menuMobile": {"decoration": {"background": d({"color": FLAECHE})}},  # sonst weiss im Dunkeln
        "module": modul})


def schalter(mitte=False):
    return knopf("Hell / Dunkel", klasse="mc5-modus", rot=False, mitte=mitte)


def fragen(*paare):
    flaeche = {"decoration": {"background": d({"color": FLAECHE}), "font": {"font": d({"color": TEXT})}}}
    teile = [block("accordion-item", {
        "title": {"innerContent": d(f), "decoration": {"font": {"font": d({"color": TEXT})}}},
        "content": {"innerContent": d(f"<p>{a}</p>"), "decoration": {"bodyFont": {"body": {"font": d({"color": LEISE})}}}},
        "openToggle": flaeche, "closedToggle": flaeche}) for f, a in paare]
    return block("accordion", {"openToggle": flaeche, "closedToggle": flaeche}, *teile)


def linie():
    return block("divider", {"divider": {"advanced": {"line": d({"color": "var(--mc5-linie)", "show": "on"})}}})


def rechtliches(mitte=False):
    return absatz('<p><a href="/impressum/">Impressum</a> <a href="/datenschutz/">Datenschutz</a></p>', mitte=mitte)


def zeile(*spalten, mittig=False):
    n = len(spalten)
    layout = {"flexWrap": "nowrap"}
    if mittig:
        layout["alignItems"] = "center"
    typ = {1: "4_4", 2: "1_2", 3: "1_3"}[n]
    breite = {1: "24_24", 2: "12_24", 3: "8_24"}[n]
    fertig = [block("column", {"module": {
        "advanced": {"type": d(typ)},
        "decoration": {"sizing": d({"flexType": breite}, phone={"flexType": "24_24"})}}}, *inhalt)
        for inhalt in spalten]
    return block("row", {"module": {
        "advanced": {"columnStructure": d(",".join([typ] * n)), "flexColumnStructure": d(f"equal-columns_{n}")},
        "decoration": {"layout": d(layout, phone={"flexWrap": "wrap"})}}}, *fertig)


def ueberschrift(text, stufe, groesse, handy, mitte=False):
    schrift = {"color": TEXT, "size": groesse, "lineHeight": "1.2em", "headingLevel": stufe}
    if mitte:
        schrift["textAlign"] = "center"
    return block("heading", {"title": {"innerContent": d(text), "decoration": {"font": {"font": d(schrift, phone={"size": handy})}}}})


def absatz(html, farbe=LEISE, mitte=False):
    schrift = {"color": farbe, "size": "17px", "lineHeight": "1.7em"}
    attrs = {"content": {"innerContent": d(html), "decoration": {"bodyFont": {"body": {"font": d(schrift)}}}}}
    if mitte:  # beim Text Modul sitzt die Ausrichtung woanders
        attrs["module"] = {"advanced": {"text": {"text": d({"orientation": "center"})}}}
    return block("text", attrs)


def knopf(text, ziel="#", klasse=None, rot=True, mitte=False):
    attrs = {"button": {
        "innerContent": d({"text": text, "linkUrl": ziel}),
        "decoration": {
            "button": d({"enable": "on"}),
            "background": d({"color": ROT if rot else FLAECHE}),
            "font": {"font": d({"color": AUF_ROT if rot else TEXT, "size": "17px", "lineHeight": "2.6em"})},
        }}}
    modul = {}
    if klasse:
        modul["htmlAttributes"] = d({"class": klasse})
    if mitte:
        modul["alignment"] = d("center")
    if modul:
        attrs["module"] = {"advanced": modul}
    return block("button", attrs)


def karte(titel, text):
    return block("blurb", {
        "title": {"innerContent": d({"text": titel}), "decoration": {"font": {"font": d({"color": TEXT})}}},
        "content": {"innerContent": d(f"<p>{text}</p>"), "decoration": {"bodyFont": {"body": {"font": d({"color": LEISE})}}}},
        "module": {"decoration": {
            "background": d({"color": FLAECHE}),
            "spacing": d({"padding": {"top": "28px", "right": "28px", "bottom": "28px", "left": "28px"}}),
        }}})


VORLAGEN = {
    "header-schlicht": abschnitt("Header schlicht", FLAECHE, "18px", zeile(
        [ueberschrift("Dein Name", "h2", "24px", "22px")],
        # Menü ans Ende, sonst liegt der Knopf am Handy auf dem aufgeklappten Menü
        [schalter()],
        [menue()],
        mittig=True)),
    "header-mitte": abschnitt("Header Mitte", FLAECHE, "18px", zeile(
        [ueberschrift("Dein Name", "h2", "28px", "24px", mitte=True), schalter(mitte=True), menue(mitte=True)])),
    "header-knopf": abschnitt("Header mit Knopf", FLAECHE, "18px", zeile(
        [ueberschrift("Dein Name", "h2", "24px", "22px")],
        [schalter()],
        [knopf("Jetzt anfragen", "/kontakt/")],
        mittig=True)),
    "footer-spalten": abschnitt("Footer Spalten", FLAECHE, "48px", zeile(
        [ueberschrift("Dein Name", "h3", "20px", "20px"), absatz("<p>Ein Satz darüber, was du machst.</p>")],
        [ueberschrift("Kontakt", "h3", "20px", "20px"), absatz('<p>E-Mail und Telefon<br /><a href="/kontakt/">Zur Kontaktseite</a></p>')],
        [ueberschrift("Rechtliches", "h3", "20px", "20px"), absatz('<p><a href="/impressum/">Impressum</a><br /><a href="/datenschutz/">Datenschutz</a></p>')])),
    "block-hero": abschnitt("Block Einstieg", BG, "96px", zeile(
        [ueberschrift("Sag hier in einem Satz, was du anbietest", "h1", "52px", "34px", mitte=True),
         absatz("<p>Ein zweiter Satz erklärt, für wen das ist und warum es sich lohnt.</p>", mitte=True),
         knopf("Jetzt anfragen", "/kontakt/", mitte=True)])),
    "block-karten": abschnitt("Block drei Karten", BG, "64px", zeile(
        [karte("Erster Vorteil", "Beschreibe kurz, was deine Besucher davon haben.")],
        [karte("Zweiter Vorteil", "Ein bis zwei Sätze reichen hier völlig aus.")],
        [karte("Dritter Vorteil", "Zum Schluss das, was dich von anderen unterscheidet.")])),
    "block-zeilen": abschnitt("Block Zeilenliste", BG, "64px",
        zeile([ueberschrift("Was ich für dich tue", "h2", "34px", "28px")]),
        *[zeile([ueberschrift(t, "h3", "22px", "20px")], [absatz(f"<p>{x}</p>"), ]) + zeile([linie()]) for t, x in (
            ("Erste Leistung", "Ein kurzer Satz, was darin steckt."),
            ("Zweite Leistung", "Ein kurzer Satz, was darin steckt."),
            ("Dritte Leistung", "Ein kurzer Satz, was darin steckt."))]),
    "block-fragen": abschnitt("Block Fragen", BG, "64px", zeile(
        [ueberschrift("Häufige Fragen", "h2", "34px", "28px"), fragen(
            ("Was kostet das?", "Nenne hier ehrlich, womit man rechnen muss."),
            ("Wie lange dauert es?", "Beschreibe den üblichen Ablauf in wenigen Sätzen."),
            ("Wie erreiche ich dich?", "Sag, auf welchem Weg und wann du antwortest."))])),
    "block-zitat": abschnitt("Block Zitat", FLAECHE, "96px", zeile(
        [ueberschrift("„Hier steht ein echtes Zitat von jemandem, der es dir erlaubt hat.“", "h2", "30px", "24px", mitte=True),
         absatz("<p>Name, Aufgabe</p>", mitte=True)])),
    "block-team": abschnitt("Block Team", BG, "64px",
        zeile([ueberschrift("Wer dahinter steht", "h2", "34px", "28px")]),
        zeile([karte("Name", "Aufgabe und ein Satz zur Person.")],
              [karte("Name", "Aufgabe und ein Satz zur Person.")],
              [karte("Name", "Aufgabe und ein Satz zur Person.")])),
    "footer-knopf": abschnitt("Footer mit Schlussknopf", FLAECHE, "64px", zeile(
        [ueberschrift("Lass uns reden", "h2", "34px", "28px", mitte=True),
         knopf("Jetzt anfragen", "/kontakt/", mitte=True),
         rechtliches(mitte=True)])),
    "footer-minimal": abschnitt("Footer minimal", FLAECHE, "20px", zeile(
        [absatz("<p>Dein Name</p>")], [rechtliches()], mittig=True)),
}

if __name__ == "__main__":
    ZIEL.mkdir(exist_ok=True)
    for name, inhalt in VORLAGEN.items():
        (ZIEL / f"{name}.html").write_text(f"<!-- wp:divi/placeholder -->\n{inhalt}<!-- /wp:divi/placeholder -->\n", encoding="utf-8")
        print("gebaut:", name)
