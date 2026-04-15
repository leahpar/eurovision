"""
Script pour extraire la liste des participants de l'Eurovision à partir du fichier HTML
sauvegardé depuis le site officiel eurovision.com.
Extrait le nom de l'artiste, le pays et le titre de la chanson.
"""
import re
from html import unescape

def extract_participants(html_file):
    with open(html_file, 'r', encoding='utf-8') as f:
        content = f.read()

    # Découpe par bloc de participant
    blocks = content.split('<div class="card-participant">')[1:]
    
    results = []
    for block in blocks:
        # Nom du participant
        name_match = re.search(r'<img alt="([^"]+)"', block)
        name = "Unknown"
        if name_match:
            name = name_match.group(1)
            if name == "Participant":
                name_match = re.search(r'<img alt="([^"]+)"', block[name_match.end():])
                if name_match:
                   name = name_match.group(1)
            
            if name == "Participant":
                url_match = re.search(r'href="/eurovision-song-contest/vienna-2026/all-participants/([^/]+)/"', block)
                if url_match:
                    name = url_match.group(1).replace('-', ' ').title()

        # Pays
        country_match = re.search(r'<p class="country-badge-name[^>]*>([^<]+)</p>', block)
        country = country_match.group(1).strip() if country_match else "Unknown"
        
        # Titre de la chanson
        # Le titre se trouve généralement après l'icône #svg-music
        song = "Unknown"
        song_match = re.search(r'href="#svg-music"></use></svg>.*?<p[^>]*>(.*?)</p>', block, re.DOTALL)
        if song_match:
            song = unescape(song_match.group(1).strip())
            song = re.sub(r'\s+', ' ', song)

        # Image (commenté car déjà fait et géré en local)
        # img_match = re.search(r'src="(https://storage\.googleapis\.com/[^"]+)"', block)
        # img_url = img_match.group(1) if img_match else "No Image"
        
        results.append({
            "name": name,
            "country": country,
            "song": song,
            # "image": img_url
        })
            
    return results

if __name__ == "__main__":
    participants = extract_participants('var/eurovision.com-2026-all-participants.html')
    for p in participants:
        print(f"{p['country']} | {p['name']} | {p['song']}")
