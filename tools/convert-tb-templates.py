"""Converts the TB team's activity email templates (Asana) into the theme's
activity content file.

    python tools/convert-tb-templates.py [design-reference/bth-asana-templates.md]

Reads the Markdown export (one "## slug" or "## slug|Version" section per
template), applies the site's text rules and writes
data/bth-activity-content.json, with a "report" that lists every change:

- prices, "based on X pax", "+ 7% VAT", "Rates: ..." and "[X,XXX]" lines go;
- the template length is kept as "length" (in the site's style, "Approx.
  4 hours"): the lengths of data/bth-activities.json follow the templates;
- emojis go (each highlight keeps a line icon name instead), links and
  one-client sales phrases go;
- template / brand names become the site's names (NAMES), typos are fixed
  (TYPOS), non-neutral claims are cut (CLAIMS); every one is reported.

The theme reads only the JSON file (Tools > BTH import > "Fill content from
TB templates"); this script is run by hand when the templates change.
"""

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SRC = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / 'design-reference' / 'bth-asana-templates.md'
OUT = ROOT / 'data' / 'bth-activity-content.json'
OURS = json.loads((ROOT / 'data' / 'bth-texts.json').read_text(encoding='utf-8'))

# Emoji of a highlight -> the theme's line icon (bth_icon()).
ICONS = {
    '🔍': 'search', '🕵': 'search', '🛒': 'cart', '🛺': 'car', '🚖': 'car', '🚜': 'car', '🚌': 'car',
    '🍳': 'utensils', '🥟': 'utensils', '🍢': 'utensils', '🚤': 'boat', '🌊': 'boat', '🥚': 'puzzle',
    '🧩': 'puzzle', '🚲': 'bike', '🥊': 'zap', '🏋': 'zap', '⚡': 'zap', '💃': 'music', '🕺': 'music',
    '🎤': 'mic', '🏆': 'award', '👀': 'eye', '👻': 'eye', '🎨': 'sparkle', '🎉': 'sparkle', '🗣': 'chat',
    '🛕': 'temple', '⛩': 'temple', '🏛': 'temple', '🪶': 'target', '🎯': 'target', '🌸': 'flower',
    '🌹': 'flower', '🌼': 'flower', '💐': 'flower', '🌺': 'flower', '🌳': 'leaf', '🍍': 'leaf',
    '🧊': 'cup', '🍹': 'cup', '🍵': 'cup', '💆': 'heart', '💘': 'heart', '👣': 'pin', '🐍': 'eye',
    '🏮': 'lantern', '🎭': 'mask', '🗺': 'map', '📱': 'mobile', '🧭': 'compass', '👥': 'users',
    '🤝': 'users', '💰': 'coins', '🔐': 'lock', '🔓': 'lock', '⏱': 'clock', '🚉': 'train',
}
# Highlights without an emoji (Night Food Tuk Tuk, Ancient City stages): title words -> icon.
WORD_ICONS = [
    ('tuk-tuk', 'car'), ('cooking', 'utensils'), ('papaya', 'utensils'), ('dessert', 'cup'),
    ('food', 'search'), ('night atmosphere', 'lantern'), ('competition', 'target'),
    ('night activity', 'star'), ('herbal', 'cup'), ('temple', 'temple'), ('royal mystery', 'temple'),
    ('climb', 'pin'), ('flirting', 'heart'), ('ghost', 'eye'), ('naga', 'eye'), ('finale', 'boat'),
    ('briefing', 'search'), ('bonus', 'sparkle'),
]

# Template / brand names -> the site's names.
NAMES = [
    ('our best-of experience from Amazing Adventure Bangkok', 'our best-of experience from Bangkok Treasure Hunts'),
    ('makes the Ultimate Trail a complete Bangkok journey', 'makes the Hybrid Ultimate Trail a complete Bangkok journey'),
    ('The Amazing Adventure: Gastro Trail', 'The Gastro Trail'),
    ('The Amazing Adventure: Cultural Trail', 'The Cultural Trail'),
    ('The Amazing Adventure: Sports Trail', 'The Sport Trail'),
    ('The Sports Trail', 'The Sport Trail'),
    ('The Amazing Adventure: Night Trail', 'The Night Trail'),
    ('The Tuk-Tuk Night Food Adventure', 'The Night Food Tuk Tuk'),
    ('The Bangkok River Race is the ultimate Amazing Race', 'The Chao Phraya Boat Race is the ultimate Amazing Race'),
    ('The Bangkok Canal Boat Race takes', 'The Canal Boat Race takes'),
    ('The Bangkok Canal Boat Race is perfect', 'The Canal Boat Race is perfect'),
    ('The Compact Edition of our Bangkok Scavenger Hunt', 'The Compact version of our Klong Toey Scavenger Hunt'),
    ('Our Bangkok Scavenger Hunt is the perfect experience', 'The Klong Toey Scavenger Hunt is the perfect experience'),
    ('the Bangkok Scavenger Hunt offers', 'the Klong Toey Scavenger Hunt offers'),
    ('The Chinatown Scavenger Hunt – Compact Edition is designed', 'The Compact version of the Chinatown Scavenger Hunt is designed'),
    ('The Compact Edition is ideal', 'The Compact version is ideal'),
    ('The Intermediate Scavenger Hunt – Chinatown Edition is', 'The Intermediate version of the Chinatown Scavenger Hunt is'),
    ('The Intermediate Edition is ideal', 'The Intermediate version is ideal'),
    ('The Complete Scavenger Hunt – Chinatown Edition is', 'The Complete version of the Chinatown Scavenger Hunt is'),
    ('The Scavenger Hunt at The Ancient City offers', 'The Ancient City Scavenger Hunt offers'),
    ('Bangkok Bloom Quest is an exciting', 'The Blossom & Street Art Adventure is an exciting'),
    ('Bangkok Bloom Quest offers', 'The Blossom & Street Art Adventure offers'),
    ('The App-Based GPS Scavenger Hunt + Budget Challenges is an interactive team-building activity', 'The GPS Hunt is an interactive, app-based team-building activity'),
]
# Non-neutral claims (superlatives about the product) -> cut.
CLAIMS = [
    ('Backed by 25 years of gamification expertise, it is an adventure no other “Amazing Race” can match.', 'It is backed by 25 years of gamification expertise.'),
    ('Designed by an expert in gamification, it’s widely recognized as one of the most immersive and intellectually stimulating detective experiences in the world. ', 'It was designed by an expert in gamification. '),
    ('Bangkok’s most thrilling detective game – solve', 'A thrilling detective game across Bangkok – solve'),
    ('excitement of a world-class escape game', 'excitement of an escape game'),
    ('Developed in collaboration with leading gamification specialists', 'Developed in collaboration with gamification specialists'),
]
# Typos and grammar (the wording is kept).
TYPOS = [
    ('Chaopraya', 'Chao Phraya'), ('Pak Khlong Talad', 'Pak Khlong Talat'), ('Krachom Tong', 'Krachom Thong'),
    ('after seminar adventure', 'after-seminar adventure'), ('time saving', 'time-saving'),
    ('celebrating the team\'s creativity', 'celebrating the teams’ creativity'),
    ('Complimentary video teaser after the event (not pro)', 'Complimentary video teaser after the event'),
    ('  ', ' '),
]
PRICE = re.compile(r'(\bTHB\b|\bVAT\b|\bRates?\s*:|^Price\s*:?$|Indicative Rate|^Based on|\[X|^With snack box|^\d[\d,]* THB)', re.I)
LENGTH = re.compile(r'^(?:⏰\s*)?(Activity Length|Length of the activity|Approximate Duration|Approx\b|Duration)\s*:?\s*(.*)$', re.I)
META = re.compile(r'^(Group Size|Format)\s*:', re.I)
SALES = re.compile(r'(we look forward to[^.]*\.|online meeting[^.]*\.|feel free to contact[^.]*\.)', re.I)
LINK = re.compile(r'https?://\S+')
EMOJI = re.compile('[\U0001F000-\U0001FAFF⌀-⏿☀-➿⬀-⯿️‍]+')

report = []

# Templates of a version that became its own page: (slug, version) -> page slug.
SPLIT = {
    ('bangkok-boat-race', 'Chao Phraya'): 'chao-phraya-boat-race',
    ('bangkok-boat-race', 'Canals'): 'canal-boat-race',
}


def log(where, text):
    report.append(where + ': ' + text)


def clean(where, text):
    """Rules on one piece of text, every change reported."""
    text = text.strip()
    for pairs, kind in ((NAMES, 'name'), (CLAIMS, 'claim cut'), (TYPOS, 'typo')):
        for a, b in pairs:
            if a in text:
                text = text.replace(a, b)
                if a != '  ':
                    log(where, f'{kind}: "{a.strip()}" → "{b.strip()}"')
    if LINK.search(text):
        log(where, 'link removed: ' + LINK.search(text).group(0))
        text = LINK.sub('', text).strip()
    for m in SALES.findall(text):
        log(where, 'sales phrase removed: "' + m + '"')
        text = text.replace(m, '').strip()
    text = text.replace("''", '"').strip()
    return re.sub(r'\s+', ' ', text)


def style_length(raw):
    """"Approximately 4H" -> "Approx. 4 hours" (the site's style)."""
    t = raw.strip().rstrip('.')
    t = re.sub(r'^(Approximately|Approx\.?|About)\s*', '', t, flags=re.I)
    t = re.sub(r'(\d)H(\d0)m?\b', lambda m: m.group(1) + ('.5' if m.group(2) == '30' else ''), t)  # 3H30 / 2h30m
    t = re.sub(r'(\d)h30m?\b', r'\1.5', t)
    t = re.sub(r'(\d(?:\.\d)?)\s*[/–-]\s*(\d(?:\.\d)?)\s*(?:H|hours?)?\b', r'\1–\2', t, flags=re.I)  # 1H30/2H, 2/2.5 hours
    t = re.sub(r'1\.5–2H', '1.5–2', t)
    t = re.sub(r'\b(\d(?:\.\d)?)\s*H\b', r'\1', t)
    t = re.sub(r'\s*hours?\b', '', t, flags=re.I).strip()
    m = re.match(r'^([\d.–]+)\s*(.*)$', t)
    if not m:
        return 'Approx. ' + t
    num, rest = m.group(1), m.group(2).strip()
    unit = 'hour' if num == '1' else 'hours'
    rest = re.sub(r'^\(\+\s*Travelling time to get there\)$', '(+ travel time)', rest, flags=re.I)
    return ('Approx. ' + num + ' ' + unit + (' ' + rest if rest else '')).strip()


def icon_for(where, title, emoji):
    for e, name in ICONS.items():
        if emoji and emoji.startswith(e):
            return name
    low = title.lower()
    for word, name in WORD_ICONS:
        if word in low:
            return name
    log(where, f'no icon for "{title}": check')
    return 'check'


def parse(slug, body):
    """One template -> {lead, about, stages, included, why, who, schedule, length}."""
    where = slug
    lines = [l.rstrip() for l in body.split('\n')]
    out = {'lead': '', 'about': '', 'stages': [], 'included': [], 'why': '', 'who': '', 'schedule': [], 'length': '', 'length_raw': ''}
    mode = 'head'
    about, why, who, tail = [], [], [], []
    stage = None
    emojis = 0
    for raw in lines:
        line = raw.strip()
        if not line or line == ',':
            if mode == 'about' and about and about[-1] != '':
                about.append('')
            continue
        if line.startswith('Asana task:'):
            out['source'] = line[len('Asana task:'):].strip()
            mode = 'title'
            continue
        if mode == 'title':
            out['template_name'] = line
            mode = 'head'
            continue
        m = LENGTH.match(line)
        if m and mode in ('head', 'title'):
            out['length_raw'] = line
            out['length'] = style_length(m.group(2) or line)
            log(where, f'template length "{line}" → "{out["length"]}" (not shown in the text)')
            continue
        if PRICE.search(line) and mode in ('head', 'title'):
            log(where, 'price line removed: "' + line + '"')
            continue
        if META.match(line):
            log(where, 'meta line removed: "' + line + '"')
            continue
        bare = EMOJI.sub('', line).strip()
        low = bare.lower().rstrip(':?')
        if low in ('summary',):
            mode = 'about'
            continue
        if low in ('highlights', 'eight stages of the hunt'):
            mode = 'stages'
            continue
        if low in ('inclusions', 'this rate includes'):
            mode = 'included'
            continue
        if low.startswith('why choose this experience'):
            mode = 'why'
            continue
        if low in ('who is it for', 'target audience'):
            mode = 'who'
            continue
        if low == 'tentative schedule':
            mode = 'schedule'
            continue
        if low.startswith('add-on: cooking class'):
            mode = 'addon'
            continue
        if mode == 'head':
            if re.match(r'^[“"\']', line):
                out['lead'] = clean(where, line.strip('“”"\' '))
            elif not out['lead']:
                out['lead'] = clean(where, line)
            else:
                about.append(line)  # Cooking class: its intro paragraph comes before the stages.
            continue
        if mode == 'about':
            about.append(line)
            continue
        if mode == 'stages':
            has_emoji = bool(EMOJI.match(line))
            if slug.startswith('ancient-city-scavenger-hunt|+ Cooking') and '–' in line:
                title, text = [p.strip() for p in line.split('–', 1)]
                out['stages'].append({'title': title, 'text': text, 'icon': icon_for(where, title, '')})
                continue
            if has_emoji:
                emojis += 1
                emoji = EMOJI.match(line).group(0)
                stage = {'title': clean(where, bare), 'text': '', 'icon': icon_for(where, bare, emoji)}
                out['stages'].append(stage)
                continue
            # No emoji: a short line without a full stop is a title (Night Food Tuk Tuk); else text.
            if (stage is None or stage['text']) and not re.search(r'[.!]$', line) and len(line) < 60 and not raw.startswith('        '):
                stage = {'title': clean(where, bare), 'text': '', 'icon': icon_for(where, bare, '')}
                out['stages'].append(stage)
            elif stage is not None:
                stage['text'] = (stage['text'] + ' ' + clean(where, bare)).strip()
            else:
                tail.append(line)
            continue
        if mode == 'included':
            if bare.lower().startswith('this rate includes'):
                continue
            item = clean(where, bare).rstrip('.')
            if item and item not in out['included']:
                out['included'].append(item)
            elif item:
                log(where, 'duplicate inclusion removed: "' + item + '"')
            continue
        if mode == 'why':
            why.append(line)
            continue
        if mode == 'who':
            who.append(line)
            continue
        if mode == 'schedule':
            m = re.match(r'^([\d:]+\s*–\s*[\d:]+)\s*\(([^)]*)\)\s*:\s*(.*)$', bare)
            if m:
                out['schedule'].append({'time': m.group(1) + ' (' + m.group(2) + ')', 'item': clean(where, m.group(3))})
            continue
        if mode == 'addon':
            out['stages'].append({'title': 'Add-on: Thai Cooking Class', 'text': clean(where, line), 'icon': 'utensils'})
            continue
    # A paragraph after the highlights without a heading ("Ideal for teams who ..."): with "why".
    if out['stages'] and not why:
        pass
    if emojis:
        log(where, f'{emojis} emojis → line icons')

    def paras(rows):
        text, block = [], []
        for row in rows + ['']:
            if row == '':
                if block:
                    text.append(' '.join(block))
                block = []
            elif re.match(r'^\s{2,}\S', row) or (block and row.strip().endswith('.') and ':' in row.strip()[:40] and rows.count(row) == 1 and slug == 'gastro-trail'):
                block.append(row)
            else:
                block.append(row.strip())
        return text

    # Gastro Trail: the summary's five steps are a list.
    if slug == 'gastro-trail':
        intro, items = [], []
        for row in about:
            if re.match(r'^(Buying|Cooking|Blindfolded|Food Presentation|Ordering)', row.strip()):
                items.append('- ' + clean(where, row))
            elif row:
                intro.append(clean(where, row))
        out['about'] = '\n'.join(intro + items)
    else:
        out['about'] = '\n\n'.join(clean(where, p) for p in paras(about) if p.strip())
    out['why'] = '\n\n'.join(clean(where, p) for p in paras(why) if p.strip())
    out['who'] = '\n\n'.join(clean(where, p) for p in paras(who) if p.strip())
    return out


def trailing_paragraphs(slug, body, entry):
    """A paragraph between the highlights and the inclusions with no heading
    (Ultimate / Hybrid Ultimate Trail, Table Escape Room): the "why"."""
    known = {s['text'] for s in entry['stages']}
    m = re.search(r'\n(Ideal for teams who[^\n]*|Explore three vibrant sides[^\n]*|This activity is the ideal solution[^\n]*)\n', body)
    if m and not entry['why']:
        entry['why'] = clean(slug, m.group(1))
        for s in entry['stages']:
            if s['text'].endswith(m.group(1).strip()):
                s['text'] = s['text'][: -len(m.group(1).strip())].strip()
        log(slug, 'closing paragraph after the highlights → "Why teams choose it"')
    return known


def main():
    md = SRC.read_text(encoding='utf-8')
    sections = re.split(r'\n## ', md)
    data = {}
    for sec in sections[1:]:
        head, _, body = sec.partition('\n')
        head = head.strip()
        if head.startswith('No template'):
            for slug in ('kids-amazing-race', 'custom-amazing-race', 'custom-scavenger-hunt', 'bank-escape'):
                log(slug, 'no template: page text kept, no new sections')
            continue
        body = body.split('\n---')[0]
        slug, _, version = head.partition('|')
        version = version.replace(' (+ base for all versions)', '').strip()
        if (slug, version) in SPLIT:  # One template per page now (Part 11).
            slug, version = SPLIT[(slug, version)], ''
        key = slug + ('|' + version if version else '')
        entry = parse(key, body)
        trailing_paragraphs(key, body, entry)
        act = data.setdefault(slug, {'versions': {}})
        if slug == 'ancient-city-scavenger-hunt' and version == 'Hunt only':
            act.update(entry)  # The base of every Ancient City version.
        elif version:
            act['versions'][version] = entry
        else:
            act.update(entry)

    # Night Trail: the 5 PM sentence is in the summary and again in "why".
    nt = data['night-trail']
    dup = 'Perfect for teams with tight schedules who want to start at 5 PM and enjoy an immersive evening of fun.'
    if dup in nt['about'] and dup in nt['why']:
        nt['why'] = nt['why'].replace(dup, '').strip()
        log('night-trail', 'repeated sentence removed from "why": "' + dup + '"')

    # Ancient City: "+ Cooking class" = base highlights + its 8 stages + the cooking add-on;
    # "+ Seaside lunch" / "+ Lunch & handcraft" = base text + one line on the add-on (our data).
    ac = data['ancient-city-scavenger-hunt']
    base = {s['title']: s for s in ac['stages']}
    detail = {
        'The Herbal Welcome': 'Thai Herbal Drink Station',
        'The Golden Temple Quest': 'The Golden Temple (Wat Phra Kaew)',
        'The Royal Mystery': 'Sanphet Prasat Palace',
        'The Sacred Climb': 'Footprint of the Lord Buddha',
        'The Art of Thai Flirting': 'Thai Flirting Style Pavilion',
        'The Ghostly Encounter': 'Thai Ghost Museum',
        'Naga & the Goddess': 'Naga Spotting Area',
        'The Royal Finale': 'The Royal Water-Course Procession',
    }
    # Each stage: its own line, then the station details of the base template (the same stations).
    merged = {
        'The Herbal Welcome': 'Taste and identify traditional Thai herbal drinks, a flavorful start to your journey.',
        'The Golden Temple Quest': 'Solve riddles at the replica of Wat Phra Kaew: place a coin on the Buddha’s footprint, find your Zodiac Pagoda, and solve the mystery of the smallest bell.',
        'The Royal Mystery': 'Explore Sanphet Prasat Palace and uncover hidden stories: discover who chaired the palace, uncover their gift, and locate the painting of Narayana defeating Nontuk.',
        'The Sacred Climb': 'A mindful ascent to a sacred mark: count the steps to reach the Footprint of the Lord Buddha.',
        'The Art of Thai Flirting': 'Discover ancient flirtations in the Flirting Pavilion: spot traditional flirting gestures, learn historic nicknames, and pose for a playful team photo imitating the style.',
        'The Ghostly Encounter': 'Encounter spirits in a spectral hall, the Thai Ghost Museum: take a rooftop photo of Sala Ramayana, and identify Thailand’s tallest ghost and the ghost with hanging internal organs.',
        'Naga & the Goddess': 'Interpret symbols in a peaceful corner: count the heads of the Naga and describe what the mythical serpent is doing.',
        'The Royal Finale': 'End by the water, where royal vessels once glided: count the boats of the Royal Water-Course Procession and identify the name of the first one.',
    }
    cook = ac['versions']['+ Cooking class']
    stages = [dict(base['Team Briefing & Golf Cart Allocation'])]
    for s in cook['stages']:
        if s['title'] in merged and detail[s['title']] in base:
            s = {'title': s['title'], 'text': merged[s['title']], 'icon': base[detail[s['title']]]['icon']}
        stages.append(s)
    addon = stages.pop()  # The cooking class goes last, after the bonus missions.
    stages.append(dict(base['Side Bonus Missions']))
    stages.append(addon)
    cook['stages'] = stages
    log('ancient-city-scavenger-hunt|+ Cooking class', 'highlights = base briefing + its 8 stages (with the base station details) + bonus missions + the cooking add-on')
    for label in ('+ Seaside lunch', '+ Lunch & handcraft'):
        line = OURS['activities']['ancient-city-scavenger-hunt']['versions'][label]['description']
        ac['versions'][label] = {'about': ac['about'] + '\n\n' + line}
        log('ancient-city-scavenger-hunt|' + label, 'no template: base text + "' + line + '" (our data)')

    # Lengths: Ben's rule (30 Oct): the template length is the site's length.
    # Table Escape Room: the template says 2h30m but its schedule adds up to 1h30.
    te = data['table-escape-room']
    te['length'] = 'Approx. 1.5 hours'
    log('table-escape-room', 'FLAG for Ben: template "Approx 2h30m", schedule adds up to 1h30 → "Approx. 1.5 hours" for now')

    for slug, act in data.items():
        for key in ('source', 'template_name', 'length_raw'):
            act.pop(key, None)
        for v in act['versions'].values():
            for key in ('source', 'template_name', 'length_raw'):
                v.pop(key, None)
            for k in [k for k, val in v.items() if val in ('', [])]:
                del v[k]
        if not act['versions']:
            del act['versions']

    out = {
        'source': 'TB "ACTIVITIES EMAIL TEMPLATES" (Asana), extracted 30 Oct 2026; converted by tools/convert-tb-templates.py',
        'rules': 'No prices, VAT, pax or rates from the templates. Emojis → icons. Site names. Lengths: the template length is the site length (Ben, 30 Oct 2026).',
        'activities': data,
        'report': report,
    }
    OUT.write_text(json.dumps(out, indent=1, ensure_ascii=False) + '\n', encoding='utf-8', newline='\n')
    print(f'{OUT.name}: {len(data)} activities, {len(report)} report lines')


if __name__ == '__main__':
    main()
