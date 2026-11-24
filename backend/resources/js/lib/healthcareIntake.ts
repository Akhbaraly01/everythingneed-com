export interface IntakeAnswer {
    key: string;
    label: string;
    options: string[];
    required: boolean;
    revealOn?: string;
    revealLabel?: string;
    revealPlaceholder?: string;
}

export interface IntakeValue {
    condition: string;
    answers: Record<string, string>;
    notes: string;
}

export const EMPTY_INTAKE: IntakeValue = {
    condition: '',
    answers: {},
    notes: '',
};

export const CONDITIONS = [
    'HIV / AIDS',
    'Diabetes',
    'Hypertension',
    'Accident or injury',
    'Malaria',
    'Typhoid fever',
    'Respiratory infection',
    'Asthma',
    'Chest pain',
    'Suspected stroke',
    'Heart disease',
    'Kidney disease',
    'Liver disease',
    'Cancer concerns',
    'Pregnancy complications',
    'Mental health concern',
    'Depression',
    'Anxiety',
    'Skin condition',
    'Eye problem',
    'Ear, nose or throat problem',
    'Dental problem',
    'Gastroenteritis',
    'Food poisoning',
    'Diarrhoea',
    'Fever',
    'Headache or migraine',
    'Back pain',
    'Joint pain',
    'Arthritis',
    'Fracture',
    'Burns',
    'Allergic reaction',
    'Snake bite',
    'Sexual health concern',
    'Tuberculosis',
    'COVID-19',
    'Post-operative follow-up',
    'Medication review',
    'Vaccination',
    'Nutrition advice',
    'Child health',
    'Elderly care',
    'Other',
];

const BASE_QUESTIONS: IntakeAnswer[] = [
    {
        key: 'visit_before',
        label: 'Have you visited a hospital or clinic for this before?',
        options: ['No, first time', 'Yes, once', 'Yes, several times', 'Not sure'],
        required: true,
    },
    {
        key: 'symptom_start',
        label: 'When did the problem start?',
        options: ['Today', '2-7 days ago', '1-4 weeks ago', '1-6 months ago', 'Longer than 6 months'],
        required: true,
    },
    {
        key: 'severity',
        label: 'How severe is it right now?',
        options: ['Mild', 'Moderate', 'Severe', 'Emergency'],
        required: true,
    },
    {
        key: 'fever',
        label: 'Do you currently have a fever?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'What temperature, and since when?',
        revealPlaceholder: 'e.g. 38.5°C since yesterday evening',
    },
    {
        key: 'breathing',
        label: 'Do you have difficulty breathing?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'Describe the breathing difficulty',
        revealPlaceholder: 'e.g. shortness of breath when walking, worse at night',
    },
    {
        key: 'bleeding',
        label: 'Is there any bleeding or heavy discharge?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'Where is the bleeding, and how much?',
        revealPlaceholder: 'e.g. nose bleed since this morning, moderate',
    },
    {
        key: 'pain_level',
        label: 'How much pain are you in?',
        options: ['None', 'Mild 1-3', 'Moderate 4-6', 'Severe 7-10'],
        required: false,
        revealOn: 'Severe 7-10',
        revealLabel: 'Where is the pain, and what does it feel like?',
        revealPlaceholder: 'e.g. sharp pain in lower right abdomen, 9/10, comes and goes',
    },
    {
        key: 'medication',
        label: 'Are you taking any medicine for this?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'Which medicines are you taking?',
        revealPlaceholder: 'e.g. amlodipine 10mg daily, paracetamol when needed',
    },
    {
        key: 'allergy',
        label: 'Do you have any known drug allergy?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'List your allergies and current medicines',
        revealPlaceholder: 'e.g. allergic to penicillin; currently on metformin 500mg twice daily',
    },
    {
        key: 'admitted',
        label: 'Are you currently admitted or awaiting admission?',
        options: ['Yes', 'No', 'Not sure'],
        required: false,
        revealOn: 'Yes',
        revealLabel: 'Which hospital or ward?',
        revealPlaceholder: 'e.g. Korle-Bu Teaching Hospital, surgical ward',
    },
];

const CONDITION_FOLLOW_UPS: Record<string, IntakeAnswer> = {
    'Diabetes': {
        key: 'diabetes_detail',
        label: 'What is happening with your diabetes?',
        options: ['High sugar reading', 'Low sugar episode', 'Foot sore', 'Medication refills', 'Routine review'],
        required: false,
    },
    'Hypertension': {
        key: 'bp_detail',
        label: 'What is your current blood pressure concern?',
        options: ['Very high reading', 'Headaches', 'Medication refills', 'Routine review', 'Not sure'],
        required: false,
    },
    'Accident or injury': {
        key: 'injury_detail',
        label: 'What kind of injury is it?',
        options: ['Road accident', 'Fall', 'Sports injury', 'Work injury', 'Domestic injury'],
        required: false,
    },
    'Pregnancy complications': {
        key: 'pregnancy_detail',
        label: 'What is the pregnancy concern?',
        options: ['Bleeding', 'Severe pain', 'High blood pressure', 'Reduced movement', 'Routine check'],
        required: false,
    },
    'Mental health concern': {
        key: 'mental_detail',
        label: 'What kind of support do you need?',
        options: ['Anxiety', 'Low mood', 'Sleep problem', 'Stress', 'Substance use'],
        required: false,
    },
    'Respiratory infection': {
        key: 'respiratory_detail',
        label: 'Which breathing symptom is strongest?',
        options: ['Cough', 'Shortness of breath', 'Wheezing', 'Chest tightness', 'Sore throat'],
        required: false,
    },
};

export function questionsFor(condition: string): IntakeAnswer[] {
    if (!condition) return BASE_QUESTIONS;
    const followUp = CONDITION_FOLLOW_UPS[condition];
    return followUp ? [...BASE_QUESTIONS, followUp] : BASE_QUESTIONS;
}
