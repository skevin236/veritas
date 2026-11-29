import json
with open('lotes_kaspersky_fase2.json', 'r', encoding='utf-8') as f:
    data = json.load(f)
v = data['vectores']
print('Total:', len(v))
ph = [x for x in v if x['label'] == 'phishing']
leg = [x for x in v if x['label'] == 'legitimo']
print('Phishing:', len(ph))
print('Legitimo:', len(leg))