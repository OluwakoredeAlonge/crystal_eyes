// Reference lists used by the nursing and consultation pickers (ICD-10 shortlist, drugs, findings).
export const R = (function () {
// Reference data used by pickers across nursing and consultation modules.
const VA_SNELLEN = ['6/4', '6/5', '6/6', '6/9', '6/12', '6/18', '6/24', '6/36', '6/60', '3/60', '2/60', '1/60', 'CF', 'HM', 'LP', 'NLP'];
const VA_NEAR = ['N5', 'N6', 'N8', 'N10', 'N12', 'N14', 'N18', 'N24', 'N36', 'N48', 'Cannot read'];
const PH_OPTS = ['PHNI', ...VA_SNELLEN.slice(0, 12)];
const COMPLAINTS = [
    'Blurred vision (distance)', 'Blurred vision (near)', 'Sudden vision loss', 'Red eye', 'Eye pain', 'Itching', 'Watering / epiphora',
    'Discharge', 'Photophobia', 'Floaters / flashes', 'Double vision', 'Headache / eye strain', 'Foreign body sensation',
    'Eye injury / trauma', 'Swelling of lid', 'Routine check / glasses review', 'Post-operative review', 'Diabetic eye screening',
    'Glaucoma follow-up', 'Dry / gritty eyes',
];
const SYMPTOMS = [
    'Pain', 'Redness', 'Discharge', 'Watering', 'Photophobia', 'Floaters', 'Flashes', 'Halos around lights', 'Curtain / shadow',
    'Distortion', 'Night vision difficulty', 'Itching', 'Foreign body sensation', 'Headache', 'Nausea / vomiting', 'Diplopia',
];
const RED_FLAGS = [
    'Sudden painless vision loss', 'Chemical splash to eye', 'Penetrating / sharp trauma', 'Severe eye pain with nausea / vomiting',
    'Curtain or shadow across vision', 'New flashes with floaters', 'Contact lens wearer with painful red eye', 'Sudden double vision',
    'Post-op worsening (pain / vision)', 'Hypopyon / cloudy cornea reported',
];
const SYSTEMIC = ['Diabetes mellitus', 'Hypertension', 'Asthma', 'Sickle cell disease', 'Thyroid disease', 'Cardiac disease', 'Renal disease', 'HIV', 'Tuberculosis', 'Pregnancy', 'Autoimmune disease'];
const OCULAR_HX = ['Glaucoma', 'Cataract', 'Cataract surgery', 'Retinal laser', 'Intravitreal injection', 'Amblyopia', 'Strabismus', 'Previous trauma', 'Uveitis', 'Dry eye', 'Keratoconus', 'Retinal detachment'];
const FAMILY_HX = ['Glaucoma', 'Diabetes', 'Hypertension', 'Blindness', 'Retinal disease', 'Cataract', 'Squint'];
const PUPIL_REACT = ['Brisk', 'Sluggish', 'Fixed', 'Poor', 'Not tested'];
const IOP_METHODS = ['Goldmann applanation', 'Non-contact (air puff)', 'iCare rebound', 'Tono-Pen', 'Schiotz', 'Digital (estimate)'];
const COLOR_OPTS = ['Normal (14/14)', 'Normal', 'Defective', 'Not tested'];
const EOM_OPTS = ['Full, no restriction', 'Restricted', 'Nystagmus present', 'Strabismus present', 'Not tested'];
const FIELD_OPTS = ['Full', 'Constricted', 'Quadrant defect', 'Hemifield defect', 'Not tested'];
const AMSLER_OPTS = ['Normal', 'Distortion', 'Scotoma', 'Not tested'];
// ---------- Slit lamp finding presets ----------
const SLIT_PRESETS = {
    lids: ['Normal', 'Blepharitis', 'Chalazion', 'Stye (hordeolum)', 'Ptosis', 'Ectropion', 'Entropion', 'Trichiasis', 'Lid edema', 'Lagophthalmos'],
    conjunctiva: ['White & quiet', 'Hyperemia', 'Follicles', 'Papillae', 'Chemosis', 'Pterygium', 'Pinguecula', 'Subconjunctival hemorrhage', 'Discharge (mucopurulent)'],
    cornea: ['Clear', 'Punctate keratitis (SPK)', 'Epithelial defect', 'Ulcer / infiltrate', 'Scar / opacity', 'Edema', 'KP (keratic precipitates)', 'Neovascularisation', 'Foreign body', 'Fluorescein: no uptake'],
    ac: ['Deep & quiet', 'Shallow', 'Cells +', 'Flare +', 'Hypopyon', 'Hyphema', 'Van Herick grade 4', 'Van Herick grade 2', 'Van Herick grade 1'],
    iris: ['Normal, round', 'Posterior synechiae', 'Iris atrophy', 'Rubeosis', 'Irregular pupil', 'Iridodonesis', 'Peripheral iridotomy patent'],
    lens: ['Clear', 'NS grade 1', 'NS grade 2', 'NS grade 3', 'NS grade 4', 'Cortical cataract', 'PSC', 'Mature cataract', 'Pseudophakia (PCIOL)', 'Aphakia', 'Posterior capsule opacification'],
};
const FUNDUS_PRESETS = {
    media: ['Clear', 'Vitreous haze', 'Vitreous hemorrhage', 'Asteroid hyalosis', 'PVD'],
    disc: ['Healthy, pink, sharp margins', 'Pale', 'Hyperemic', 'Edematous (papilledema)', 'Cupped', 'Disc hemorrhage', 'Tilted disc'],
    cdr: ['0.1', '0.2', '0.3', '0.4', '0.5', '0.6', '0.7', '0.8', '0.9', '1.0'],
    macula: ['Foveal reflex present', 'Foveal reflex dull', 'Macular edema', 'Drusen', 'Pigmentary changes', 'Hard exudates', 'Epiretinal membrane', 'Macular hole', 'Subretinal fluid'],
    vessels: ['Normal caliber', 'Attenuated', 'AV nicking', 'Tortuous', 'Dot-blot hemorrhages', 'Microaneurysms', 'Cotton wool spots', 'Neovascularisation', 'Venous beading', 'Sheathing'],
    periphery: ['Flat, attached', 'Lattice degeneration', 'Retinal tear', 'Retinal detachment', 'Laser scars', 'Pigmented lesion'],
};
const ICD10 = [
    { code: 'H52.1', label: 'Myopia' }, { code: 'H52.0', label: 'Hypermetropia' }, { code: 'H52.2', label: 'Astigmatism' },
    { code: 'H52.4', label: 'Presbyopia' }, { code: 'H52.3', label: 'Anisometropia and aniseikonia' },
    { code: 'H25.9', label: 'Age-related cataract, unspecified' }, { code: 'H25.1', label: 'Age-related nuclear cataract' },
    { code: 'H25.0', label: 'Age-related incipient cataract' }, { code: 'H26.9', label: 'Cataract, unspecified' }, { code: 'Z96.1', label: 'Presence of intraocular lens (pseudophakia)' },
    { code: 'H40.10', label: 'Primary open-angle glaucoma' }, { code: 'H40.00', label: 'Glaucoma suspect / ocular hypertension' },
    { code: 'H40.2', label: 'Primary angle-closure glaucoma' }, { code: 'H40.5', label: 'Secondary glaucoma' },
    { code: 'H10.1', label: 'Acute atopic conjunctivitis (allergic)' }, { code: 'H10.0', label: 'Mucopurulent conjunctivitis' },
    { code: 'H10.3', label: 'Acute conjunctivitis, unspecified' }, { code: 'H11.0', label: 'Pterygium' }, { code: 'H11.1', label: 'Conjunctival degeneration (pinguecula)' },
    { code: 'H16.0', label: 'Corneal ulcer' }, { code: 'H16.1', label: 'Superficial keratitis without conjunctivitis' }, { code: 'H18.6', label: 'Keratoconus' },
    { code: 'H04.12', label: 'Dry eye syndrome' }, { code: 'H04.2', label: 'Epiphora (watering eye)' }, { code: 'H00.0', label: 'Hordeolum (stye)' },
    { code: 'H00.1', label: 'Chalazion' }, { code: 'H01.0', label: 'Blepharitis' }, { code: 'H02.4', label: 'Ptosis of eyelid' },
    { code: 'E11.31', label: 'Type 2 DM with mild non-proliferative diabetic retinopathy' }, { code: 'E11.32', label: 'Type 2 DM with moderate NPDR' },
    { code: 'E11.34', label: 'Type 2 DM with severe NPDR' }, { code: 'E11.35', label: 'Type 2 DM with proliferative diabetic retinopathy' }, { code: 'E11.3', label: 'Type 2 DM, no retinopathy (ophthalmic screening)' },
    { code: 'H34.1', label: 'Central retinal artery occlusion' }, { code: 'H34.8', label: 'Retinal vein occlusion' },
    { code: 'H35.3', label: 'Age-related macular degeneration' }, { code: 'H35.0', label: 'Hypertensive retinopathy' },
    { code: 'H33.0', label: 'Retinal detachment with break' }, { code: 'H43.1', label: 'Vitreous hemorrhage' }, { code: 'H43.3', label: 'Vitreous floaters / opacities' },
    { code: 'H46', label: 'Optic neuritis' }, { code: 'H47.1', label: 'Papilledema' },
    { code: 'H20.0', label: 'Acute anterior uveitis (iridocyclitis)' }, { code: 'H44.0', label: 'Endophthalmitis' },
    { code: 'H50.0', label: 'Esotropia' }, { code: 'H50.1', label: 'Exotropia' }, { code: 'H53.0', label: 'Amblyopia' }, { code: 'H53.2', label: 'Diplopia' },
    { code: 'H54.0', label: 'Blindness, both eyes' }, { code: 'H54.7', label: 'Unspecified visual loss' }, { code: 'H57.1', label: 'Ocular pain' },
    { code: 'S05.0', label: 'Corneal abrasion / conjunctival injury' }, { code: 'T15.0', label: 'Foreign body on cornea' }, { code: 'S05.9', label: 'Ocular injury, unspecified' },
    { code: 'H31.0', label: 'Chorioretinal scars' }, { code: 'H21.0', label: 'Hyphema' }, { code: 'Z01.00', label: 'Routine eye examination' }, { code: 'Z09', label: 'Follow-up examination after treatment' },
];
const DRUGS = [
    { name: 'Moxifloxacin 0.5%', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Antibiotic' },
    { name: 'Ciprofloxacin 0.3%', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Antibiotic' },
    { name: 'Tobramycin-dexamethasone', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Antibiotic/steroid' },
    { name: 'Chloramphenicol 0.5%', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Antibiotic' },
    { name: 'Erythromycin 0.5%', form: 'eye ointment', dose: 'thin strip', freq: 'BD', eye: 'OU', class: 'Antibiotic' },
    { name: 'Prednisolone acetate 1%', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Steroid' },
    { name: 'Dexamethasone 0.1%', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Steroid' },
    { name: 'Olopatadine 0.1%', form: 'eye drops', dose: '1 drop', freq: 'BD', eye: 'OU', class: 'Antihistamine' },
    { name: 'Ketotifen 0.025%', form: 'eye drops', dose: '1 drop', freq: 'BD', eye: 'OU', class: 'Antihistamine' },
    { name: 'Carboxymethylcellulose 0.5% (artificial tears)', form: 'eye drops', dose: '1 drop', freq: 'QID', eye: 'OU', class: 'Lubricant' },
    { name: 'Hypromellose 0.3% (gel)', form: 'eye gel', dose: '1 drop', freq: 'TDS', eye: 'OU', class: 'Lubricant' },
    { name: 'Latanoprost 0.005%', form: 'eye drops', dose: '1 drop', freq: 'Nocte', eye: 'OU', class: 'Glaucoma (PGA)' },
    { name: 'Timolol 0.5%', form: 'eye drops', dose: '1 drop', freq: 'BD', eye: 'OU', class: 'Glaucoma (beta-blocker)' },
    { name: 'Dorzolamide-timolol', form: 'eye drops', dose: '1 drop', freq: 'BD', eye: 'OU', class: 'Glaucoma (combo)' },
    { name: 'Brimonidine 0.2%', form: 'eye drops', dose: '1 drop', freq: 'TDS', eye: 'OU', class: 'Glaucoma (α-agonist)' },
    { name: 'Acetazolamide 250 mg', form: 'tablet', dose: '1 tab', freq: 'TDS', eye: 'PO', class: 'Carbonic anhydrase inh.' },
    { name: 'Cyclopentolate 1%', form: 'eye drops', dose: '1 drop', freq: 'STAT', eye: 'OU', class: 'Cycloplegic' },
    { name: 'Atropine 1%', form: 'eye drops', dose: '1 drop', freq: 'BD', eye: 'OU', class: 'Cycloplegic' },
    { name: 'Tropicamide 1%', form: 'eye drops', dose: '1 drop', freq: 'STAT', eye: 'OU', class: 'Mydriatic' },
    { name: 'Ketorolac 0.5%', form: 'eye drops', dose: '1 drop', freq: 'TDS', eye: 'OU', class: 'NSAID' },
    { name: 'Acyclovir 3% ointment', form: 'eye ointment', dose: 'thin strip', freq: '5x daily', eye: 'OU', class: 'Antiviral' },
    { name: 'Acyclovir 400 mg', form: 'tablet', dose: '1 tab', freq: '5x daily', eye: 'PO', class: 'Antiviral' },
    { name: 'Paracetamol 500 mg', form: 'tablet', dose: '2 tabs', freq: 'TDS PRN', eye: 'PO', class: 'Analgesic' },
    { name: 'Ibuprofen 400 mg', form: 'tablet', dose: '1 tab', freq: 'TDS', eye: 'PO', class: 'Analgesic' },
    { name: 'Doxycycline 100 mg', form: 'tablet', dose: '1 cap', freq: 'BD', eye: 'PO', class: 'Antibiotic' },
    { name: 'Ciprofloxacin 500 mg', form: 'tablet', dose: '1 tab', freq: 'BD', eye: 'PO', class: 'Antibiotic' },
    { name: 'Vitamin A palmitate', form: 'eye ointment', dose: 'thin strip', freq: 'BD', eye: 'OU', class: 'Lubricant' },
];
const FREQS = ['STAT', 'Nocte', 'Daily', 'BD', 'TDS', 'QID', 'Q2H', 'Hourly', '5x daily', 'PRN', 'Weekly'];
const DURATIONS = ['1 day', '3 days', '5 days', '7 days', '10 days', '14 days', '1 month', '3 months', 'Ongoing'];
const INVESTIGATIONS = [
    'OCT macula', 'OCT RNFL / optic nerve', 'Visual field (Humphrey 24-2)', 'Visual field (Humphrey 10-2)', 'Fundus photography', 'Fluorescein angiography (FFA)',
    'B-scan ultrasound', 'A-scan biometry', 'Corneal topography', 'Pachymetry', 'Gonioscopy', 'Dilated fundus exam', 'Cycloplegic refraction',
    'Orthoptic assessment', 'Schirmer test', 'Tear break-up time', 'Corneal scrape / culture', 'Fasting blood sugar', 'HbA1c', 'Lipid profile', 'ESR / CRP', 'Orbital CT / MRI',
];
const PROCEDURES = [
    'Foreign body removal', 'Lid margin / epilation', 'Chalazion incision & curettage', 'Nasolacrimal duct syringing', 'Laser iridotomy (YAG PI)', 'YAG capsulotomy',
    'Panretinal photocoagulation', 'Focal / grid laser', 'Intravitreal injection (anti-VEGF)', 'Subconjunctival injection', 'Punctal plug insertion', 'Cataract surgery (phaco + IOL)',
    'Pterygium excision', 'Trabeculectomy', 'Corneal cross-linking', 'Suture removal',
];
const REFERRALS = ['Retina specialist', 'Glaucoma specialist', 'Cornea specialist', 'Oculoplastics', 'Neuro-ophthalmology', 'Paediatric ophthalmology', 'Endocrinologist / physician', 'Neurology', 'Emergency (same-day)'];
const FOLLOWUPS = ['Same day review', '24 hours', '48 hours', '1 week', '2 weeks', '1 month', '3 months', '6 months', '12 months', 'As needed (PRN)', 'Discharged'];
const VISIT_TYPES = ['New patient', 'Follow-up', 'Emergency', 'Routine eye exam', 'Post-op review', 'Diabetic screening', 'Glaucoma review', 'Refraction / glasses'];

return { VA_SNELLEN, VA_NEAR, PH_OPTS, COMPLAINTS, SYMPTOMS, RED_FLAGS, SYSTEMIC, OCULAR_HX, FAMILY_HX, PUPIL_REACT, IOP_METHODS, COLOR_OPTS, EOM_OPTS, FIELD_OPTS, AMSLER_OPTS, SLIT_PRESETS, FUNDUS_PRESETS, ICD10, DRUGS, FREQS, DURATIONS, INVESTIGATIONS, PROCEDURES, REFERRALS, FOLLOWUPS, VISIT_TYPES };
})();
window.R = R
