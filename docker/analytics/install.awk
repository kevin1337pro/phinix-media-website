# Use literal matches so an unexpected footer or privacy notice fails the build.
function snippet(file,    row, data) {
    while ((getline row < file) > 0) data = data row "\n"
    close(file)
    if (!length(data)) exit 1
    return data
}
function replace_once(before, after,    pos) {
    pos = index($0, before)
    if (!pos) return 0
    if (index(substr($0, pos + length(before)), before)) exit 1
    $0 = substr($0, 1, pos - 1) after substr($0, pos + length(before))
    return 1
}
BEGIN {
    panel = snippet(folder "/panel.html")
    if (sub(/GA4_ID/, id, panel) != 1) exit 1
    if (sub(/GTM_ID/, container, panel) != 1) exit 1
    privacy = snippet(folder "/privacy.html")
    footer = "<a href=\"/datenschutz/\">Datenschutz</a></p>"
    settings = "<button type=\"button\" data-analytics-settings aria-controls=\"analytics-panel\" aria-expanded=\"false\" hidden>Statistik</button>"
}
{
    if (index($0, "data-phinix-analytics")) exit 1
    head += replace_once("</head>", "<link rel=\"stylesheet\" href=\"" css "\">\n</head>")
    links += replace_once(footer, footer "\n" settings)
    body += replace_once("</body>", panel "<script defer src=\"" js "\"></script>\n</body>")
    if (FILENAME == "./datenschutz/index.html") {
        intro += replace_once("Die öffentlich bereitgestellte Website verwendet nach aktuellem technischen Stand keine Analyse-, Marketing- oder Profiling-Dienste, keine Kontaktformulare und keine extern geladenen Schriftarten.", "Informationen zur freiwilligen Reichweitenmessung findest du in Abschnitt 5.")
        notice += replace_once("Die öffentlich zugängliche Website setzt keine Analyse- oder Marketing-Cookies ein und verwendet keine Reichweitenmessung. ", "")
        section += replace_once("5. Cookies, Reichweitenmessung und lokale Schriftarten</h2>", "5. Cookies, Reichweitenmessung und lokale Schriftarten</h2>\n" privacy)
    }
    print
}
END {
    if (head != 1 || links != 1 || body != 1) exit 1
    if (FILENAME == "./datenschutz/index.html" && (intro != 1 || notice != 1 || section != 1)) exit 1
}
