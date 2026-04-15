"""
Script pour mettre à jour le fichier config/data/eurovision.json avec les artistes
et les URLs des images extraites du fichier HTML.
"""
import json
import re

def extract_participants(html_file):
    with open(html_file, 'r', encoding='utf-8') as f:
        content = f.read()

    blocks = content.split('<div class="card-participant">')[1:]
    
    results = {}
    for block in blocks:
        # Participant name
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

        # Country
        country_match = re.search(r'<p class="country-badge-name[^>]*>([^<]+)</p>', block)
        country = country_match.group(1).strip() if country_match else "Unknown"
        
        # Image
        img_match = re.search(r'src="(https://storage\.googleapis\.com/[^"]+)"', block)
        img_url = img_match.group(1) if img_match else ""
        
        results[country] = {
            "name": name,
            "image": img_url
        }
            
    return results

def update_json(json_file, participants):
    with open(json_file, 'r', encoding='utf-8') as f:
        data = json.load(f)

    updated_count = 0
    for code, info in data['performances'].items():
        country_name = info['name']
        # Special cases for mapping
        mapping = {
            "Czech Republic": "Czechia",
        }
        search_name = mapping.get(country_name, country_name)
        
        if search_name in participants:
            p = participants[search_name]
            info['metadata']['artist'] = p['name']
            info['metadata']['photo'] = p['image']
            updated_count += 1
        else:
            print(f"Warning: {country_name} ({search_name}) not found in extracted participants")

    with open(json_file, 'w', encoding='utf-8') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
    
    print(f"Updated {updated_count} performances.")

if __name__ == "__main__":
    participants = extract_participants('var/eurovision.com-2026-all-participants.html')
    update_json('config/data/eurovision.json', participants)
