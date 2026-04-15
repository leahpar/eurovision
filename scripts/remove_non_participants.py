"""
Script pour supprimer les pays qui ne participent pas du fichier config/data/eurovision.json.
"""
import json

def remove_non_participants(json_file, non_participants_names):
    with open(json_file, 'r', encoding='utf-8') as f:
        data = json.load(f)

    # Find the keys to remove
    keys_to_remove = []
    for code, info in data['performances'].items():
        if info['name'] in non_participants_names:
            keys_to_remove.append(code)
    
    # Remove them
    for key in keys_to_remove:
        print(f"Removing {data['performances'][key]['name']} ({key})")
        del data['performances'][key]

    with open(json_file, 'w', encoding='utf-8') as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
    
    print(f"Successfully removed {len(keys_to_remove)} countries.")

if __name__ == "__main__":
    non_participants = ["Spain", "Netherlands", "Ireland", "Slovenia", "Iceland"]
    remove_non_participants('config/data/eurovision.json', non_participants)
