"""
Script pour télécharger les photos des participants de l'Eurovision
et mettre à jour les chemins dans le fichier config/data/eurovision.json
pour utiliser des fichiers locaux.
"""
import json
import os
import subprocess
import re

def sanitize_filename(name):
    # Remove non-alphanumeric characters and replace spaces with underscores
    name = re.sub(r'[^a-zA-Z0-9\s]', '', name)
    return name.lower().replace(' ', '_')

def download_and_update(json_file, base_dir, public_path):
    with open(json_file, 'r', encoding='utf-8') as f:
        data = json.load(f)

    if not os.path.exists(base_dir):
        os.makedirs(base_dir)

    updated_count = 0
    for code, info in data['performances'].items():
        photo_url = info['metadata'].get('photo', '')
        if photo_url.startswith('http'):
            country_name = info['name']
            clean_name = sanitize_filename(country_name)
            
            # Extension: try to guess from URL or use .webp as default
            ext = '.webp'
            if '.jpg' in photo_url.lower() or '.jpeg' in photo_url.lower():
                ext = '.jpg'
            elif '.png' in photo_url.lower():
                ext = '.png'
            
            filename = f"{clean_name}{ext}"
            local_full_path = os.path.join(base_dir, filename)
            local_web_path = os.path.join(public_path, filename)
            
            print(f"Downloading {country_name} photo to {local_full_path}...")
            try:
                # Use curl to download
                subprocess.run(['curl', '-s', '-L', photo_url, '-o', local_full_path], check=True)
                info['metadata']['photo'] = local_web_path
                updated_count += 1
            except subprocess.CalledProcessError as e:
                print(f"Failed to download {photo_url}: {e}")

    with open(json_file, 'w', encoding='utf-8') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
    
    print(f"Successfully downloaded {updated_count} photos and updated JSON.")

if __name__ == "__main__":
    download_and_update(
        'config/data/eurovision.json', 
        'public/images/eurovision/2026/', 
        '/images/eurovision/2026/'
    )
