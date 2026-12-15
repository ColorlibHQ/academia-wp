"""Generate the six full-site designs. Ordinary core blocks stay editable."""
import pgen as b
from pgen import group as box, t, para, heading as h, buttons

# Eyebrow, title, lead, first collection, secondary link, editorial detail, next step.
HOMES = {
    'academy': ('Online learning  /  Short courses', 'Make time to learn something useful.', 'Choose a project, work through short lessons and get personal feedback from a tutor.', 'Choose a learning path', 'Browse courses', 'A lesson that fits into lunch', 'Watch a ten-minute demonstration. Try it on your own project, then upload one piece of work for a tutor to review.', 'Talk through your first course'),
    'university': ('Undergraduate study', 'Ideas begin on campus.', 'Find a degree, meet your department and see where your first year could take you.', 'Explore our faculties', 'Find a degree', 'An afternoon on campus', 'Start in the quadrangle, visit a teaching lab and finish at the riverside library. Student guides lead each Wednesday tour.', 'Come to an open day'),
    'school': ('Nursery and primary  /  Ages 3–11', 'Little steps, big discoveries.', 'From the first coat peg to the last school play, we help every child find their place.', 'A day at our school', 'Find your class', 'Meet us at the garden gate', 'Families join us on Friday mornings for a walk through the classrooms and a story in the garden. Younger siblings are welcome.', 'See the school in person'),
    'bootcamp': ('Full-stack development  /  12 weeks', 'Ship your first web app.', 'Build in pairs, review real pull requests and present a working product in your final sprint.', 'Your build schedule', 'Explore the syllabus', 'Bring a project to code review', 'Every Thursday a mentor reads your code with you. Take away a smaller change to try, a test to write and a plan for the next sprint.', 'Find a cohort that fits'),
    'language': ('Small-group English  /  A1–C2', 'Let’s talk.', 'Practise the conversations you need at work, at home and out in the city. Start with a friendly level check.', 'Which group sounds like you?', 'Compare levels', 'A short conversation with a tutor', 'Tell a tutor about your week, read a short message and talk about your goals. We recommend a group and send a sample lesson.', 'Try a placement conversation'),
    'studio': ('Open studios  /  Art and music', 'Make a little noise.', 'A neighbourhood workshop for curious hands and ears. Come for one evening or make it a weekly habit.', 'On the studio calendar', 'See workshops', 'Open bench on Sundays', 'Bring a print in progress or a half-written piece. Share tools, listen to other makers and take an idea home.', 'Reserve a place at the table'),
}
# Name | introduction | three items, each with a practical detail.
PAGES = {
'academy': {
'courses': 'Build a portfolio, one course at a time|Each online course ends with a small project you can share.|Interface design:Sketch and test a checkout flow over six weeks.|Data for decisions:Build a spreadsheet dashboard in four guided projects.|Writing for the web:Edit and publish a short feature with a tutor.',
'instructors': 'The people behind your feedback|Pick a tutor by the kind of work you want to make.|Mira Chen:Product designer. Bring a wireframe to Monday office hours.|Alex Imani:Data analyst. Join the Thursday spreadsheet clinic.|Sam Rivera:Editor. Share a paragraph at the Friday writing desk.',
'pricing': 'Pay for the time you need|Start with a single course or add a regular feedback session.|Self-paced · £45:Short videos, exercises and a downloadable project brief.|Guided · £95:One project review and a month of group office hours.|Mentored · £180:Four private calls and a final portfolio review.',
'about': 'Learning around working life|Our classroom opens whenever you have a spare half hour.|Watch:Each topic starts with a short screen recording and transcript.|Practise:Complete one task using the downloadable examples.|Reflect:Compare your choices with a tutor’s annotated version.',
'contact': 'What would you like to learn?|Tell us about your goal, the time you have and a course that interests you.|Course advice:Ask us to compare two learning paths.|Tutor availability:Include your time zone and two possible days.|Access needs:Request a sample transcript or a different lesson format.'},
'university': {
'programmes': 'Degrees and departments|Explore a subject before choosing a route into your first year.|Arts and humanities:Study history through local archives and oral histories.|Engineering:Build a working prototype in the first-year design lab.|Life sciences:Take a field notebook from the riverbank to the laboratory.',
'admissions': 'From enquiry to enrolment|Prepare your application in three stages. Confirm dates with your department.|October · Choose a course:Read entry criteria and attend an open seminar.|January · Apply:Send your statement, qualifications and reference.|June · Plan your arrival:Confirm your place and arrange housing.',
'faculty': 'Research you can join|Meet the teaching teams running undergraduate research groups.|The oral history lab:Dr Patel leads interviews with local makers.|Energy systems:Professor Ali studies storage for community power networks.|River ecology:Dr Evans maps changes to the wetlands with students.',
'campus': 'A walk from the main gate|Allow an hour for this accessible route through the centre of campus.|01 · The quadrangle:Meet your guide by the clock tower at the east entrance.|02 · Teaching studios:See the project rooms and shared fabrication benches.|03 · The library:Finish with a reading room tour and questions over tea.',
'contact': 'Plan a campus visit|Choose a visit format and tell the welcome office which course interests you.|Wednesday tours:Meet a student guide at the east entrance at 14:00.|Saturday open day:Bring a guest to a department talk and housing tour.|Remote visits:Ask for a video call with a student ambassador.'},
'school': {
'classes':'Find your child’s year group|Small groups grow through stories, experiments and time outdoors.|Nursery · Ages 3–4:Play mornings in the garden and a quiet story corner.|Infants · Ages 5–7:Daily reading partners, number games and creative play.|Juniors · Ages 8–11:Longer projects, science club and a school play.',
'teachers':'A familiar face at the gate|Meet the adults who welcome children into school each morning.|Ms Bell · Nursery:Runs music circles and family settling-in mornings.|Mr Green · Infants:Leads phonics workshops for children and carers.|Ms Shah · Juniors:Coordinates the nature journal and school council.',
'admissions':'Joining our school|We welcome enquiries throughout the year. Contact us for current places.|Visit together:Come for a Friday walk with our family liaison teacher.|Request a place:Tell the office the year group and preferred starting term.|Settle in:Join a short classroom visit before the first full day.',
'about':'The school year outdoors|Each term brings a new project for the whole school to share.|Autumn · Gather:Collect seeds and label the garden beds.|Spring · Grow:Start seedlings in the classroom and record their progress.|Summer · Share:Invite families to the garden exhibition.',
'contact':'Come for a Friday morning|Arrange a tour with the school office. Choose a week and tell us how many adults will visit.|09:15 · Welcome:Sign in at reception beside the main gate.|09:30 · Classrooms:See a reading session and explore the garden.|10:00 · Questions:Meet the admissions team over a cup of tea.'},
'bootcamp': {
'syllabus':'The twelve-week build|Follow one project from an empty repository to a public demo.|Weeks 01–04 · Front end:Build an accessible interface with HTML, CSS and JavaScript.|Weeks 05–08 · Back end:Connect a database, design an API and test the integration.|Weeks 09–12 · Launch:Work in a team to ship a product and present it on demo day.',
'outcomes':'Show the work behind the code|Leave with three pieces of evidence for your next interview.|A live product:Present the problem you solved and the tradeoffs you made.|A public repository:Document setup, tests and the decisions behind a feature.|A technical walkthrough:Record a five-minute demo and practise follow-up questions.',
'mentors':'Get unstuck with a mentor|Choose a clinic to match the problem you are solving.|Monday · UI lab:Leah reviews interaction states and keyboard access.|Wednesday · Data lab:Dev helps you trace requests through the app.|Friday · Careers:Jo runs a practice interview using your own repository.',
'pricing':'Fund your training|Compare ways to pay for the same twelve-week programme.|Up front · £2,400:One payment before the cohort starts.|Monthly · 3 × £800:Split the fee across three scheduled payments.|Employer funded:Request a course outline and an invoice for your team.',
'contact':'Choose your cohort|Send your preferred start and a link to a project if you have one.|January · Remote:Weekday sessions from 09:00 to 15:00 UK time.|April · On campus:Pair at a shared desk from Monday to Friday.|September · Hybrid:Join two on-site labs each week and study remotely between them.'},
'language': {
'courses':'English at your level|Use these everyday situations to choose a starting point.|A1–A2 · Getting started:Introduce yourself, order a meal and ask for directions.|B1–B2 · Everyday fluency:Explain a problem at work and tell a story with confidence.|C1–C2 · Advanced speaking:Lead a discussion and practise the language of negotiation.',
'tutors':'Meet your conversation partners|Each tutor runs one small group and a weekly drop-in.|Rosa · First steps:Build vocabulary with pictures and short dialogues.|Ali · Working English:Rehearse meetings and presentations with a partner.|Eva · Exam practice:Work on timing and clear answers in a mock speaking test.',
'fees':'Choose a study rhythm|Books and conversation club are included for the term.|Evenings · £160:Eight Tuesdays from 18:30 to 20:00.|Intensive · £320:Two weeks of weekday morning classes.|Private · £38:One 50-minute session on a topic you choose.',
'contact':'Book a level check|Ask for a free fifteen-minute conversation. Tell us when you are free and why you want to learn.|Say hello:Start with a familiar topic in a video call.|Try a task:Read a short note and explain what you would do next.|Get a recommendation:Receive a level, a class time and a practice activity.'},
'studio': {
'workshops':'Pick a workshop|All materials are included. Wear something you can get ink on.|Tue · Linocut evenings:Carve a small block and print a two-colour edition. £32.|Thu · Songwriting circle:Turn a voice memo into a verse and chorus. £18.|Sat · Life on paper:Draw a still life in charcoal and soft pastels. £25.',
'teachers':'Artists at the workbench|Our teachers keep a studio practice alongside their classes.|Nic · Printmaker:Works with layered shapes and hand-mixed inks.|Bea · Composer:Builds songs from field recordings and found sounds.|Lou · Illustrator:Leads location sketching and experimental drawing.',
'about':'Three spaces under one roof|Come for a class or ask about independent practice time.|Print room:A tabletop press, drying racks and water-based inks.|Listening room:An upright piano and a quiet corner for recording.|Drawing loft:North-facing windows, easels and shared paper stock.',
'contact':'Book studio time|Send the workshop name, preferred date and number of places. We confirm availability by email.|Group workshop:Try a single class with materials provided.|Private tuition:Request a one-hour session with a teacher.|Open bench:Reserve a Sunday place to finish your own project.'}}

ART = {
    'academy': ('hero-academy.avif', 'Student carrying books and a notebook'),
    'university': ('learning/quad.svg', 'Illustration of the campus quadrangle and clock tower'),
    'school': ('learning/garden.svg', 'The schoolhouse among the garden trees'),
    'language': ('learning/dialogue.svg', 'Two speech bubbles with a sound wave and a reply'),
    'studio': ('learning/press.svg', 'Two-colour music note print with overlapping shapes'),
}
ACTIONS = dict(academy='Ask about a course', university='Plan a visit', school='Book a visit', bootcamp='Join a cohort', language='Check my level', studio='Book a lesson')
NAMES = dict(academy='Learning paths', university='Faculties', school='Year groups', bootcamp='Sprints', language='Levels', studio='Workshops')
NEWS = dict(academy='From the tutor desk', university='Campus news', school='Family notices', bootcamp='Build log', language='Conversation club', studio='Studio notes')

def wrap(slug, role, content, ground=None):
    return box(box(content, align='wide', layout='default', class_name='ac-inside', gap='40'),
               align='full', class_name=f'ac-block ac-{slug} ac-{role}', bg=ground, gap='20')

def label(text):
    return para(t(text), class_name='ac-kicker', size='small')

def desc(text):
    return para(t(text), class_name='ac-copy')

def art(slug):
    if slug == 'bootcamp':
        code = label('terminal  /  app') + ''.join(para(t(row)) for row in [
            '$ npm run test','✓  keyboard navigation','✓  course search','✓  mobile checkout','3 tests passed','$ git push origin main'])
        return box(code, layout='default', class_name='ac-terminal', gap='20')
    path, alt = ART[slug]
    return b.image(b.uri('assets/images/'+path), b.tattr(alt), class_name='ac-poster')

def action(slug, second=False):
    items = [dict(text=t(ACTIONS[slug]), url='#ac-action')]
    if second:
        items.append(dict(text=t(HOMES[slug][4]), url='#ac-choices', style='is-style-outline'))
    return buttons(items, gap='30')

def entries(rows):
    parts = []
    for i, row in enumerate(rows):
        name, detail = row.split(':', 1)
        parts.append(box(para(f'0{i+1}', class_name='ac-number')+h(t(name), level=3, size='large')+desc(detail),
                         layout='default', class_name='ac-entry', gap='20'))
    return box(''.join(parts), class_name='ac-entries', layout='default')

def front(slug):
    tag, title, lead, heading, _, feature, note, close = HOMES[slug]
    first = next(iter(PAGES[slug].values())).split('|')[2:]
    if slug=='school':
        first=['8.30 am · Welcome:A soft start with a story, a puzzle or a song.', '10.30 am · Explore:Take a measuring tape and a sketchbook into the garden.', '2 pm · Create:Make a puppet, play a tune or rehearse a class story.']
    text = box(label(tag)+h(t(title),level=1)+desc(lead)+action(slug,True),class_name='ac-words',layout='default', gap='40')
    opening = art(slug)+text if slug in ('language','studio') else text+art(slug)
    yield wrap(slug,'opening',opening,'surface' if slug in ('language','school') else None)
    yield wrap(slug,'choices',h(t(heading))+entries(first),None if slug in ('language','school') else 'surface')
    yield wrap(slug,'feature',label(HOMES[slug][0].split('  /')[0])+h(t(feature))+desc(note))
    yield wrap(slug,'action',h(t(close))+desc(PAGES[slug]['contact'].split('|')[1])+action(slug),'surface')

def support(slug,key,value):
    title, lead, *rows = value.split('|')
    intro = box(label(HOMES[slug][0].split('  /')[0])+h(t(title),level=1)+desc(lead),layout='default',gap='30',class_name='ac-words')
    primary = key == next(iter(PAGES[slug]))
    if primary:
        intro = art(slug)+intro if slug in ('studio','language') else intro+art(slug)
    elif key == 'contact':
        intro += buttons([dict(text=t('Send an email'),url='#ac-email')])
    content = wrap(slug,'intro' if primary else 'detail',intro,None if slug=='bootcamp' else 'surface')
    content += wrap(slug,'choices',h(t({'contact':'Before you get in touch','teachers':'Meet the team','instructors':'Office hours','admissions':'How to get started','pricing':'Compare options','fees':'Class times','tutors':'Weekly groups','about':'A closer look','faculty':'Research groups','campus':'Tour stops','outcomes':'Your portfolio','mentors':'Weekly clinics'}.get(key,NAMES[slug])))+entries(rows))
    if primary:
        content += '<!-- wp:shortcode -->[academia_course_browser hide_empty="1"]<!-- /wp:shortcode -->'
    if key=='contact':
        content += wrap(slug,'action',h(t(HOMES[slug][-1]))+para(t('Email the team to arrange the next step.'))+buttons([dict(text=t('Send an email'),url='#ac-email')]),'surface')
    else:
        content += wrap(slug,'action',h(t(HOMES[slug][-1]))+action(slug),'surface')
    return content

def generate():
    for slug, pages in PAGES.items():
        def save(key,title,body):
            b.write_pattern(key,title=title,cats='academia_page, academia',keywords='education, '+slug,
                            desc=title,body=body,inserter=False)
        save('demo-'+slug,'Demo · '+slug,''.join(front(slug)))
        for key,value in pages.items():
            save(slug+'-'+key,value.split('|')[0],support(slug,key,value))
        footer = '<!-- wp:site-title {"level":0} /-->'+desc(HOMES[slug][2])
        nav = '<!-- wp:navigation {"overlayMenu":"never","layout":{"type":"flex","flexWrap":"wrap"}} /-->'
        save('end-'+slug,NEWS[slug],wrap(slug,'footer',box(footer,layout='default',gap='20')+nav))
