from pathlib import Path
from datetime import date
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_LEFT
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import mm
from reportlab.platypus import (SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle,
    PageBreak, Image, KeepTogether, HRFlowable, Flowable)
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase import pdfmetrics
from pypdf import PdfReader, PdfWriter

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / 'docs' / 'assignment4'
ASSETS = OUT / 'assets'
OUT.mkdir(parents=True, exist_ok=True)
INK = colors.HexColor('#101B32'); PURPLE = colors.HexColor('#7161F5')
MUTED = colors.HexColor('#62728D'); PALE = colors.HexColor('#F3F5FA')
TEAL = colors.HexColor('#12A684'); LINE = colors.HexColor('#DCE2EE')

styles = getSampleStyleSheet()
styles.add(ParagraphStyle(name='CoverTitle', parent=styles['Title'], fontName='Helvetica-Bold', fontSize=30, leading=36, textColor=INK, alignment=TA_LEFT, spaceAfter=12))
styles.add(ParagraphStyle(name='Sub', parent=styles['Normal'], fontName='Helvetica', fontSize=12, leading=18, textColor=MUTED, spaceAfter=8))
styles.add(ParagraphStyle(name='H1x', parent=styles['Heading1'], fontName='Helvetica-Bold', fontSize=19, leading=23, textColor=INK, spaceBefore=8, spaceAfter=9, keepWithNext=True))
styles.add(ParagraphStyle(name='H2x', parent=styles['Heading2'], fontName='Helvetica-Bold', fontSize=12, leading=15, textColor=PURPLE, spaceBefore=8, spaceAfter=5, keepWithNext=True))
styles.add(ParagraphStyle(name='Bodyx', parent=styles['BodyText'], fontName='Helvetica', fontSize=9.2, leading=13.2, textColor=INK, spaceAfter=6))
styles.add(ParagraphStyle(name='Smallx', parent=styles['BodyText'], fontName='Helvetica', fontSize=7.5, leading=10, textColor=MUTED, spaceAfter=3))
styles.add(ParagraphStyle(name='Cellx', parent=styles['BodyText'], fontName='Helvetica', fontSize=7.1, leading=9.2, textColor=INK, spaceAfter=0))
styles.add(ParagraphStyle(name='CellHeadx', parent=styles['BodyText'], fontName='Helvetica-Bold', fontSize=7.2, leading=9.2, textColor=colors.white, spaceAfter=0))
styles.add(ParagraphStyle(name='Codex', parent=styles['Code'], fontName='Courier', fontSize=8.1, leading=11, leftIndent=8, backColor=PALE, borderPadding=7, spaceBefore=3, spaceAfter=8))

def P(text, style='Bodyx'):
    return Paragraph(text, styles[style])

def table(data, widths, header=True, font=7.1):
    cooked=[]
    for ri,row in enumerate(data):
        cooked.append([P(str(c), 'CellHeadx' if header and ri==0 else 'Cellx') for c in row])
    t=Table(cooked, colWidths=widths, repeatRows=1 if header else 0, hAlign='LEFT')
    cmds=[('VALIGN',(0,0),(-1,-1),'TOP'),('GRID',(0,0),(-1,-1),0.35,LINE),('LEFTPADDING',(0,0),(-1,-1),5),('RIGHTPADDING',(0,0),(-1,-1),5),('TOPPADDING',(0,0),(-1,-1),5),('BOTTOMPADDING',(0,0),(-1,-1),5)]
    if header: cmds += [('BACKGROUND',(0,0),(-1,0),INK),('ROWBACKGROUNDS',(0,1),(-1,-1),[colors.white,PALE])]
    t.setStyle(TableStyle(cmds)); return t

class ClassDiagram(Flowable):
    def __init__(self): self.width=500; self.height=205
    def draw(self):
        c=self.canv
        def box(x,y,w,h,label,sub=''):
            c.setFillColor(PALE if 'Base' not in label and 'Micro' not in label else colors.HexColor('#EEEAFE'))
            c.setStrokeColor(PURPLE); c.roundRect(x,y,w,h,5,fill=1,stroke=1)
            c.setFillColor(INK); c.setFont('Helvetica-Bold',7.5); c.drawCentredString(x+w/2,y+h-12,label)
            if sub: c.setFont('Helvetica',6.4); c.setFillColor(MUTED); c.drawCentredString(x+w/2,y+7,sub)
        box(170,160,160,34,'BaseUser','abstract')
        for x,lab,sub in [(5,'TeenFreelancer','guardian rule'),(170,'GuardianApprover','consent'),(335,'LocalClient','client actions')]:
            box(x,105,160,34,lab,sub); c.setStrokeColor(MUTED); c.line(250,160,x+80,139)
        box(70,55,160,34,'MicroGig','abstract')
        box(255,5,112,34,'CreativeDesignGig','watermark / fee')
        box(385,5,112,34,'TechTutoringGig','verified minutes')
        c.setStrokeColor(MUTED); c.line(150,55,311,39); c.line(150,55,441,39)
        c.setFillColor(MUTED); c.setFont('Helvetica',6.5); c.drawString(5,0,'Inheritance; subclasses specialize role, payout and deliverable behavior.')

class EntityDiagram(Flowable):
    def __init__(self): self.width=500; self.height=168
    def draw(self):
        c=self.canv
        def box(x,y,w,h,label,fields):
            c.setFillColor(colors.white);c.setStrokeColor(PURPLE);c.roundRect(x,y,w,h,4,fill=1,stroke=1)
            c.setFillColor(INK);c.setFont('Helvetica-Bold',7);c.drawString(x+6,y+h-12,label)
            c.setStrokeColor(LINE);c.line(x+5,y+h-16,x+w-5,y+h-16)
            c.setFont('Helvetica',5.8);c.setFillColor(MUTED)
            for i,f in enumerate(fields): c.drawString(x+6,y+h-25-9*i,f)
        box(8,84,105,72,'users',['PK id','role, email'])
        box(155,84,105,72,'gigs',['PK id','FK client_id'])
        box(300,84,140,72,'gig_applications',['PK id','FK gig_id','FK freelancer_id'])
        box(8,0,130,65,'freelancer_profiles',['PK/FK user_id','expertise, bio'])
        box(185,0,130,65,'application_messages',['PK id','FK application_id'])
        box(360,0,130,65,'application_offers',['PK id','FK application_id'])
        c.setStrokeColor(MUTED); c.setLineWidth(.8)
        for p in [(113,120,155,120),(260,120,300,120),(60,84,73,65),(370,84,250,65),(405,84,425,65)]:
            c.line(*p); c.setFillColor(MUTED); c.circle(p[2],p[3],1.5,stroke=0,fill=1)
        c.setFont('Helvetica',6);c.setFillColor(MUTED);c.drawString(8,158,'PK = primary key | FK = foreign key | 1:N links shown from parent to child')

def footer(canvas, doc):
    canvas.saveState(); w,h=A4
    canvas.setStrokeColor(LINE); canvas.line(18*mm,15*mm,w-18*mm,15*mm)
    canvas.setFont('Helvetica',7.5); canvas.setFillColor(MUTED)
    canvas.drawString(18*mm,10*mm,'HunarTeen | SEL-311 | Fall 2026')
    canvas.drawRightString(w-18*mm,10*mm,f'{doc.page}')
    canvas.restoreState()

def build_addendum(path, kind):
    title = 'Updated Software Requirements Specification' if kind=='SRS' else 'Updated Software Design Specification'
    baseline = ROOT / 'docs' / ('Software Requirements Specification.pdf' if kind=='SRS' else 'Software Design Specification.pdf')
    buildtmp = OUT / '.pptx-draft'; buildtmp.mkdir(parents=True, exist_ok=True)
    appendix = buildtmp / f'{kind}_v1.1_Addendum.pdf'
    doc=SimpleDocTemplate(str(appendix),pagesize=A4,rightMargin=19*mm,leftMargin=19*mm,topMargin=19*mm,bottomMargin=21*mm,title=title,author='HunarTeen team')
    story=[P(title+' - Version 1.1 Addendum','H1x'),P('Project HunarTeen | Bahria University Islamabad Campus | SEL-311 | Fall 2026 | 16 December 2026','Sub'),P('Baseline document: '+baseline.name+' (v1.0). This addendum records requirement and design changes in the implemented semester-project build. The original baseline PDF is preserved and prepended to this addendum in the delivered v1.1 file.'),P('Change summary','H2x')]
    rows=[['Area','Version 1.1 update'],['Roles and eligibility','Teen freelancers are ages 15-19 and require an approved guardian link before accepting funded work. Adult freelancers register as the separate freelancer role (20+). Clients and parents have separate dashboards and permissions.'],['Identity','New account registration uses a Gmail SMTP OTP flow; pending role values include teen, freelancer, parent and client. Passwords are stored as hashes.'],['Marketplace','A client can post a gig and receive multiple freelancer applications, compare profile expertise/experience/bio/reviews, negotiate via application chat and offers, then select one freelancer.'],['Safety','Teen parent approval is recorded before teen work acceptance. Guardian-facing activity and approval views support supervision. Adult freelancers do not require a parent link.'],['Payments','Safepay integration is sandbox-only. The application stores transaction/escrow states and demo release notifications. Wallet number/provider is collected as a payout preference; no production JazzCash/EasyPaisa transfer is implemented.'],['Local Pakistan workflows','PKR-first gig budgets, Pakistani mobile number validation, Urdu/English writing/translation, CV/forms and local digital-help categories are included.'],['Deployment boundary','React/Vite may be served by Vercel. PHP API, MySQL and local file uploads remain on the user’s laptop and require uptime, connectivity and a secure reachable tunnel. Public availability is best-effort and not guaranteed.']]
    story.append(table(rows,[42*mm,130*mm])); story += [Spacer(1,8),P('Updated architecture/design notes','H2x')]
    if kind=='SRS':
        story += [P('Functional requirements added or clarified','H2x')]
        bullets=['FR-OTP: A registration request stores a time-limited hashed OTP; verification creates an account only after a correct code. SMTP credentials are environment secrets.','FR-ADULT: A user aged 20 or older can create and use an independent freelancer account. A 20-year-old must not be forced into the teen/guardian role.','FR-APPLY: Multiple freelancers can apply to an open gig; a client chooses at most one selected application.','FR-NEGOTIATE: Client and applicant exchange messages and price offers scoped to the application.','FR-PROFILE: Freelancer profile exposes expertise, experience, bio and completed-work reviews to clients.','FR-GUARDIAN: Parents can act on linked teen approvals and observe relevant activity.','FR-WALLET: Parent/adult payout preference records JazzCash or EasyPaisa provider and number. This is data capture only in the current demo.','FR-SANDBOX: Safepay checkout and webhook are sandbox test flows; user-facing text must not claim that real funds or mobile-wallet transfers occurred.','NFR-LOCAL: Vercel frontend and laptop-hosted API/database have a network and uptime dependency; the owner must keep local services and tunnel running.']
        story += [P('• '+b) for b in bullets]
    else:
        story += [P('Design deltas','H2x'),P('Persistence adds/uses `freelancer_profiles`, `gig_applications`, `application_messages`, `application_offers`, `application_guardian_reviews`, `freelancer_reviews`, `email_verifications`, and notification/escrow records. `email_verifications.role` must include `freelancer` in both fresh schema and upgrade path.'),P('The application tier now separates `GmailOtpMailer`, `GuardianConsentService`, `EscrowTransactionService`, `SafepayService`, `WatermarkPreviewService`, `SkillBadgeService`, and `DisputeResolutionService`. Marketplace controllers authorize participants before reading/writing application threads or offers. `InputValidator::wallet()` centralizes wallet provider/number/name rules.'),P('Operational design constraints','H2x'),P('Secrets belong in `backend/.env` and must never be committed. Configure the MySQL account for localhost access during local work. Do not expose MySQL directly to the public Internet. For a laptop API, use an authenticated/secured tunnel and restrict its access; a temporary quick tunnel is not an uptime SLA. Uploaded media is stored locally and is unavailable when the laptop or server is off.'),P('Payment-state model','H2x'),P('The browser return URL is not the payment authority. Backend callback/webhook and provider verification determine sandbox state. Transaction rows and notifications illustrate funding/release, while wallet payout is a simulated notification; no real disbursement occurs.'),P('Verification status','H2x'),P('The current local run confirms PHP syntax, model/validation checks and frontend production build. A live MySQL account, Gmail SMTP message delivery, Safepay sandbox webhook, and public network reachability were not run during this verification. Refer to the test matrix and report for exact scope.')]
    story += [Spacer(1,8),P('Compatibility and migration','H2x'),P('For an existing HunaarTeen database, execute the supplied marketplace upgrade script after backing up local data. For a fresh install, execute `backend/database/schema.sql`. Apply migration steps only once and confirm existing users/data are preserved; schema installation does not reset table contents.'),P('Team / course','H2x'),P('Raja Abdul Wahab Satti (09-131242-098) | Zara Sumbal (09-131242-100) | Engr. Saad Mazhar | Bahria University, H-11 Campus, Islamabad')]
    doc.build(story,onFirstPage=footer,onLaterPages=footer)
    writer=PdfWriter(); writer.append(str(baseline)); writer.append(str(appendix)); writer.add_metadata({'/Title':title+' v1.1','/Author':'HunarTeen team'})
    with open(path,'wb') as f: writer.write(f)
    return appendix

def build_report(path):
    doc=SimpleDocTemplate(str(path),pagesize=A4,rightMargin=18*mm,leftMargin=18*mm,topMargin=18*mm,bottomMargin=21*mm,title='HunarTeen Final Project Report',author='Raja Abdul Wahab Satti; Zara Sumbal')
    s=[]
    s += [Spacer(1,20*mm),P('HunarTeen','CoverTitle'),P('Earn young. Earn safe.','Sub'),HRFlowable(width='100%',thickness=2,color=PURPLE,spaceBefore=5,spaceAfter=16),P('FINAL PROJECT REPORT','H1x'),P('A secure micro-gig and escrow marketplace for Pakistani teenage and adult freelancers','Sub'),Spacer(1,10*mm)]
    s.append(table([['Submitted by','Roll number','Proposed responsibility'],['Raja Abdul Wahab Satti','09-131242-098','Backend, database, safety and payment workflow'],['Zara Sumbal','09-131242-100','Frontend, marketplace workflow, QA and prototype comparison']],[57*mm,32*mm,83*mm]))
    s += [Spacer(1,12*mm),P('Bahria University Islamabad Campus | Department of Software Engineering | SEL-311 Software Construction | Fall 2026 | Section BSE-5B','Sub'),P('Submitted to Engr. Saad Mazhar | Report date: 16 December 2026','Sub'),P('Repository: https://github.com/wahab-satti/HunaarTeen','Smallx'),PageBreak()]
    s += [P('1. Problem, users and objectives','H1x'),P('Young people in Pakistan can build digital skills but face barriers to safe first work: limited trusted local opportunities, payment uncertainty, adult supervision requirements for minors and platform onboarding friction. HunarTeen is a semester-project prototype that brings local micro-gigs, guardian oversight for teen work and a PKR-first workflow into one marketplace.'),P('Users','H2x'),P('Teen freelancer (15-19): completes eligible gigs after linked guardian approval. Adult freelancer (20+): applies independently. Client: posts a scoped gig, compares applicants, negotiates, selects one worker and approves completion. Parent/guardian: links with a teen, reviews activity/requests and manages payout preference. Administrator: supports moderation/configuration.'),P('Objectives','H2x'),P('Support registration and role-based access; create and apply to micro-gigs; give clients candidate choice and price negotiation; provide freelancer profiles/reviews; gate teen funded work with guardian approval; represent payments through Safepay sandbox and an internal ledger; demonstrate responsive dashboards and dynamic updates.'),P('2. SRS/SDS summary and changes since v1.0','H1x'),P('The baseline SRS/SDS PDFs define a three-tier marketplace for teen work, guardian approvals, gigs, submissions, escrow and skills. Version 1.1 addenda are appended to the originals in this submission. The implementation expanded the baseline to include independent adult freelancers, Gmail OTP, multi-applicant client selection, conversation/offers, profiles and reviews, and Pakistan-relevant service categories. It clarified that wallet payout is only a preference and simulated notification, not a real mobile-wallet integration.'),P('Design/tool link','H2x'),P('No Figma or Canva URL was supplied. `docs/PROTOTYPE.pdf` is the approved high-fidelity prototype reference; the local app screenshots provide the implementation comparison.'),PageBreak()]
    s += [P('3. Architecture','H1x'),P('The design is layered: React/Vite presentation, PHP 8 JSON API and application logic, MySQL persistence through PDO, plus integrations for Gmail SMTP and Safepay sandbox. The local deployment puts PHP, MySQL and uploads on the owner’s laptop. Vercel can serve the frontend, but the laptop, network, database process and tunnel must remain available for remote access.'),P('Runtime architecture','H2x')]
    # Editable-like vector architecture diagram in PDF
    boxes=[(18,180,46,28,'Users'),(75,180,46,28,'React / Vite'),(135,180,46,28,'PHP API'),(195,180,46,28,'Services'),(255,180,46,28,'MySQL')]
    from reportlab.platypus import Flowable
    class Diagram(Flowable):
        def __init__(self, items, width=500, height=105): self.items=items; self.width=width; self.height=height
        def draw(self):
            c=self.canv
            xs=[10,107,204,301,398]; labels=['Users / roles','React + Vite','PHP API','Domain services','MySQL / PDO']
            for i,(x,lbl) in enumerate(zip(xs,labels)):
                c.setFillColor(PALE if i not in (2,3) else colors.HexColor('#EEEAFE')); c.setStrokeColor(PURPLE if i in (2,3) else LINE); c.roundRect(x,55,82,34,6,fill=1,stroke=1)
                c.setFillColor(INK); c.setFont('Helvetica-Bold',7); c.drawCentredString(x+41,69,lbl)
                if i<4: c.setStrokeColor(MUTED); c.line(x+82,72,xs[i+1]-5,72); c.line(xs[i+1]-9,75,xs[i+1]-5,72); c.line(xs[i+1]-9,69,xs[i+1]-5,72)
            c.setFillColor(MUTED); c.setFont('Helvetica',7); c.drawCentredString(240,30,'Gmail SMTP   |   Safepay sandbox   |   local file storage   |   5-second polling')
    s += [Diagram([],width=500,height=100),P('API controllers enforce role/participant rules and coordinate services. Models hold domain rules. The PHP front controller catches unexpected errors, logs diagnostic details and returns a generic JSON error. Frontend requests use the JSON API and poll for activity updates. Uploaded files reside on local storage.'),P('4. Database and data relationships','H1x'),P('The schema contains more than four related tables. Core entities include users, gigs, applications, messages, offers, guardian links/reviews, submissions, transactions, freelancer profiles/reviews, notifications and email verifications.'),table([['Parent / owner','Related data','Purpose'],['users','freelancer_profiles','Profile details and payout preference'],['users (client)','gigs','Client owns posted opportunities'],['gigs','gig_applications','Many freelancers can apply; client selects one'],['gig_applications','application_messages / application_offers','Negotiation and scoped chat'],['gig_applications + users','application_guardian_reviews','Guardian approval for teen applicant'],['gigs + users','submissions / transactions / reviews','Delivery, sandbox ledger and rating']],[45*mm,67*mm,60*mm]),P('Data safety: never commit `.env`; local MySQL should not be exposed directly. Back up data before applying upgrades. A laptop-hosted service depends on power, internet, firewall and tunnel availability.', 'Smallx'),PageBreak()]
    s += [P('5. OOP concepts and code locations','H1x'),table([['Concept','Location','Implementation'],['Encapsulation','`BaseUser.php`, `TeenFreelancer.php`','Protected state; public methods validate password, age and gig acceptance.'],['Inheritance','`BaseUser` -> `TeenFreelancer`, `GuardianApprover`, `LocalClient`','Shared account behavior; roles specialize decisions.'],['Inheritance','`MicroGig` -> `CreativeDesignGig`, `TechTutoringGig`','Gig subclasses provide category-specific rules.'],['Polymorphism','`MicroGig.php` and gig subclasses','Shared payout/deliverable operations behave differently by gig type.'],['Collections / loops','`Router.php`, `SkillBadgeService.php`','Routes and submitted answer collections are iterated.'],['Error handling','`public/index.php`, `Core/Api.php`','Unexpected exceptions are logged and converted to JSON; expected errors have codes/messages.'],['Validation','`Core/InputValidator.php`','Normalizes/validates email, phone, money and wallet inputs.']],[33*mm,59*mm,80*mm]),P('Coupling and cohesion','H2x'),P('Domain service responsibilities are separated: GmailOtpMailer sends OTP; GuardianConsentService handles consent; EscrowTransactionService records demo escrow transitions; SafepayService owns provider integration; WatermarkPreviewService handles previews; SkillBadgeService scores quizzes; DisputeResolutionService resolves dispute rules. Controllers coordinate these areas. Some persistence SQL remains inside controller workflows, which is a known cohesion/coupling improvement opportunity.'),P('Refactoring: repeated wallet validation was moved into `InputValidator::wallet()` and shared by freelancer and parent wallet operations. The common rule now has one owner and produces normalized provider, number and account name.'),P('Before (representative repeated rule)','H2x'),P("$provider = $data['wallet_provider'] ?? '';\n$number = InputValidator::phone($data['wallet_number'] ?? '');\nif (!in_array($provider, ['JazzCash', 'EasyPaisa'], true)) { Api::fail(...); }",'Codex'),P('After','H2x'),P("$wallet = InputValidator::wallet($data);",'Codex'),P('6. Test results','H1x'),P('The PHP validation/model runner produced 26/26 passing checks, including invalid inputs, wrong password, teen age boundaries, guardian rule, payout calculation, watermarked deliverables, quiz threshold, and schema/migration regression. The Vite production build succeeded. All 149 PHP files under backend, including bundled vendor dependencies, passed syntax checks; PHP 8.6 printed a non-blocking `curl_close()` deprecation from the third-party Safepay SDK.'),P('Full input/expected/actual rows are in `TEST_CASES.md`. MySQL-backed workflows, Gmail SMTP delivery, live Safepay sandbox authorization/webhook, and public tunnel reachability were not exercised in this verification environment. Do not interpret the passing source checks as full external integration tests.'),PageBreak()]
    s += [P('7. Bug log','H1x'),P('The complete five-entry log, including cause, discovery, resolution and commit limitations, is in `BUG_LOG.md`. Summary: malformed JSX was fixed; an npm optional native binding needed dependency reinstall; Composer lacked PHP curl/mbstring/zip; backend health was unavailable because the PHP server was stopped; and final review found the freelancer OTP role missing from the pending-verification enum, which was corrected in schema and migration files.'),P('Git record and evidence','H2x'),P('The local history had two baseline documentation commits on main. Implementation snapshot `dea3fb2` adds the application source and its tests. The final report/deck/spec packaging follows in a separate commit; the `v1.0` tag marks that package. The available local history has one branch and no pull requests. The earlier setup faults happened before code was tracked, so separate original fix commits cannot be verified. All commits visible in this local repository are authored as wahab-satti; the proposed responsibilities are a team plan, not Git-verified Zara authorship.'),P('Local Git history excerpt','H2x')]
    git_img=ASSETS/'git_history.png'
    if git_img.exists(): s += [Image(str(git_img),width=162*mm,height=32*mm),P('Rendered from `git log --graph --oneline --decorate`; captured at implementation snapshot `dea3fb2`, before this final packaging commit.','Smallx')]
    s += [P('8. Prototype versus running application','H1x'),P('The supplied PDF prototype shows an early green-accented landing/auth and role panel concept. The current localhost captures use navy/purple dashboards, role-specific summary cards, parent approval and marketplace forms. Role workflows and core concepts remain aligned; color system, spacing and information density evolved. Source screenshots were supplied by the user in chat and are not independently verified as the final post-change build.'),P('Prototype reference: landing/auth','H2x')]
    img=ASSETS/'prototype_landing.png'
    if img.exists(): s += [Image(str(img),width=165*mm,height=70*mm),P('Reference image rendered from the supplied `docs/PROTOTYPE.pdf`.','Smallx')]
    s += [PageBreak(),P('Prototype and running screens','H1x')]
    for caption,filename in [('Teen dashboard (user-provided localhost capture)','teen_workspace.png'),('Client workspace (user-provided localhost capture)','client_workspace.png'),('Parent dashboard (user-provided localhost capture; direct contact details redacted)','parent_workspace.png')]:
        p=ASSETS/filename
        if p.exists():
            s += [P(caption,'H2x'),Image(str(p),width=164*mm,height=85*mm),Spacer(1,3)]
    s += [P('One-page prototype, login and role panel captures are also available as separate PNGs in `docs/assignment4/assets/`. The prototype is a PDF, not a clickable Figma project.','Smallx'),PageBreak()]
    s += [P('9. Contribution plan and presentation','H1x'),P('Contribution table below is a proposed division requested by the student. Local Git history has no author evidence for Zara’s work, so the table should be confirmed by both members before submission.'),table([['Member','Proposed contribution','Presentation sections'],['Raja Abdul Wahab Satti','PHP API, MySQL schema/migrations, roles, guardian rules, escrow/Safepay sandbox, deployment and local setup','Problem/requirements; architecture and database; backend/payment flow'],['Zara Sumbal','React workflows, profiles/applications/chat UI, prototype comparison, QA records and report/presentation editing','Role journeys; prototype comparison; testing/bug log; lessons learned'],['Both','Requirements/design review, test walkthrough, demo and viva preparation','Conclusion and questions']],[42*mm,83*mm,47*mm]),P('10-12 slide content plan','H2x'),P('1 Cover; 2 Problem/users; 3 Requirements and role rules; 4 Architecture; 5 Class/OOP concepts; 6 ER/database; 7 Marketplace/negotiation demo; 8 Parent safety and sandbox payments; 9 Prototype vs current UI; 10 Test results and bug highlights; 11 Refactoring, Git and contributions; 12 Conclusion and lessons learned.'),P('10. Demo and viva','H1x'),P('Suggested five-minute demo order: introduce local Pakistani youth problem; create/post a client gig; show a freelancer profile/application and client negotiation; show parent approval for teen work; show sandbox and ledger language; explain schema and a validation test. Keep PHP API, MySQL and (if needed) tunnel running. State clearly that real EasyPaisa/JazzCash transfers are not implemented.'),P('Repository deliverables','H2x'),P('See `HunarTeen_Final_Presentation.pptx`, updated SRS/SDS PDFs, `TEST_CASES.md`, `BUG_LOG.md`, `DESIGN_AND_DEMO.md`, `backend/database/schema.sql`, and `tests/run_model_checks.php`. The final tag is named `v1.0`.'),P('Limitations and next work','H2x'),P('Before public demonstration: confirm DB migrations on a backup, verify OTP delivery with the configured Gmail account, run Safepay sandbox authorization and webhook tests, confirm server-side transaction verification, restrict tunnel exposure, and retest on the exact deployed build. Laptop hosting has no availability guarantee; a laptop shutdown or network change interrupts remote access. Mobile wallet payout remains simulated.'),P('Sources','H2x'),P('Primary project sources: HunarTeen Proposal.pdf; Software Requirements Specification.pdf v1.0; Software Design Specification.pdf v1.0; PROTOTYPE.pdf; current backend/frontend source; local test output captured 16 December 2026. Assignment wording and institution details were provided by the project team.')]
    # Required diagrams and evidence tables are embedded in the report itself.
    s += [PageBreak(),P('Appendix A. Class diagram','H1x'),P('The core inheritance hierarchy and specialized gig behaviors are shown below.','Bodyx'),ClassDiagram(),P('Polymorphism is demonstrated by category-specific payout and deliverable methods; shared callers can use the MicroGig contract.','Smallx'),PageBreak(),P('Appendix B. ER relationship diagram','H1x'),P('Central entities and foreign-key relationships are summarized below; other schema tables include guardian approvals, submissions, transactions, notifications, reviews, badges and webhook events.','Bodyx'),EntityDiagram(),P('The complete schema is in `backend/database/schema.sql`.','Smallx'),PageBreak(),P('Appendix C. Test cases: input, expected and actual','H1x'),P('Executed locally on 16 December 2026. `PASS by inspection` indicates the condition was asserted from route code rather than against a live database.','Smallx')]
    test_rows=[
      ['#','Input / action','Expected','Actual'],
      ['1','Email with spaces/caps','Lowercase trimmed email','PASS: normalized'],['2','Malformed email','Validation error','PASS: request_error'],['3','Pakistani mobile 03001234567','Accepted','PASS'],['4','Phone 12345','Validation error','PASS: request_error'],['5','Amount 2500','PKR 2500','PASS'],['6','Zero budget','Rejected','PASS: request_error'],['7','EasyPaisa + valid phone','Normalized wallet','PASS'],['8','Unsupported provider Other','Rejected','PASS: request_error'],['9','Fresh schema freelancer OTP role','Role included','PASS: enum present'],['10','Existing DB freelancer migration','Role enum altered','PASS: SQL present'],['11','Teen age 15','Eligible','PASS'],['12','Teen age 14','Rejected','PASS'],['13','Teen age 19','Eligible','PASS'],['14','Age 20 using teen role','Rejected from teen role','PASS'],['15','Teen accepts without parent approval','Blocked','PASS'],['16','Correct password hash','Matches','PASS'],['17','Wrong password hash','No match','PASS'],['18','Design gig 1000 less 5%','Payout 950','PASS'],['19','Design with watermark flag','Accepted','PASS'],['20','Design without watermark','Rejected','PASS'],['21','Tutoring 1000 less 5%','Payout 950','PASS'],['22','Tutoring with verified minutes','Accepted','PASS'],['23','Tutoring with zero minutes','Rejected','PASS'],['24','Five correct quiz answers','100% score','PASS'],['25','Quiz exactly 80%','Fails above-80 rule','PASS'],['26','Wrong credentials login route','HTTP 401','PASS by source inspection; no DB run']]
    s.append(table(test_rows,[12*mm,57*mm,48*mm,57*mm]))
    s += [PageBreak(),P('Appendix D. Bug log','H1x'),P('Historical faults were described by the user during setup. The app source was initially untracked, so prior setup-only fixes have no verifiable individual source commits.','Smallx')]
    bug_rows=[['ID','Fault / cause','How found and fix','Commit evidence'],
      ['B1','Vite JSX parse error from invalid string concatenation in component prop.','Vite pointed to App.jsx line 53; expression corrected; production build now passes.','Fixed before implementation source was committed; no isolated original commit.'],
      ['B2','Rolldown optional native package missing/invalid in node_modules.','Vite named Win32 binding; npm install restored dependency.','Environment repair; no code commit.'],
      ['B3','Composer dependencies failed because curl, mbstring and zip were absent.','Composer platform diagnostics; PHP extensions/zip enabled, SDK installed.','Local setup; no source commit.'],
      ['B4','API health connection refused while PHP server was stopped.','curl failed; starting PHP server made /api/health return success JSON.','Operational correction; no source commit.'],
      ['B5','Adult freelancer OTP role absent from email_verifications enum.','Compared auth roles with fresh schema/upgrade migration; added freelancer and regression checks.','Included in final source snapshot commit; see Git summary.']]
    s.append(table(bug_rows,[12*mm,54*mm,62*mm,46*mm]))
    doc.build(s,onFirstPage=footer,onLaterPages=footer)

if __name__=='__main__':
    build_addendum(OUT/'HunarTeen_SRS_v1.1.pdf','SRS')
    build_addendum(OUT/'HunarTeen_SDS_v1.1.pdf','SDS')
    build_report(OUT/'HunarTeen_Final_Project_Report.pdf')
    print('PDF outputs generated')
