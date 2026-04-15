"""
Script pour extraire la liste des participants de l'Eurovision à partir du fichier HTML
sauvegardé depuis le site officiel eurovision.com.
Extrait le nom de l'artiste, le pays et l'URL de l'image de profil.
"""
import re
from html import unescape

def extract_participants(html_file):
    with open(html_file, 'r', encoding='utf-8') as f:
        content = f.read()

    # Participants are within <div class="card-participant">
    participant_blocks = re.findall(r'<div class="card-participant">.*?</div>\s+</div>\s+</div>\s+</div>', content, re.DOTALL)
    
    # Actually, let's just find the names, countries, and images
    blocks = content.split('<div class="card-participant">')[1:]
    
    results = []
    for block in blocks:
        # Participant name from the first img alt
        name_match = re.search(r'<img alt="([^"]+)"', block)
        if name_match:
            name = name_match.group(1)
            if name == "Participant": # Skip the generic one
                name_match = re.search(r'<img alt="([^"]+)"', block[name_match.end():])
                if name_match:
                   name = name_match.group(1)
            
            # If name is still "Participant", try to find it in the URL
            if name == "Participant":
                url_match = re.search(r'href="/eurovision-song-contest/vienna-2026/all-participants/([^/]+)/"', block)
                if url_match:
                    name = url_match.group(1).replace('-', ' ').title()

            # Country
            country_match = re.search(r'<p class="country-badge-name[^>]*>([^<]+)</p>', block)
            country = country_match.group(1).strip() if country_match else "Unknown"
            
            # Image
            img_match = re.search(r'src="(https://storage\.googleapis\.com/[^"]+)"', block)
            img_url = img_match.group(1) if img_match else "No Image"
            
            results.append({
                "name": name,
                "country": country,
                "image": img_url
            })
            
    return results

if __name__ == "__main__":
    participants = extract_participants('var/eurovision.com-2026-all-participants.html')
    for p in participants:
        print(f"{p['country']} | {p['name']} | {p['image']}")
