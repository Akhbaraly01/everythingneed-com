export interface HealthIntake {
  condition_category: string;
  body_area: string;
  duration: string;
  severity: string;
  red_flags: string[];
  notes: string;
}

export const EMPTY_HEALTH_INTAKE: HealthIntake = {
  condition_category: '',
  body_area: '',
  duration: '',
  severity: '',
  red_flags: [],
  notes: '',
};

interface Props {
  value: HealthIntake;
  onChange: (value: HealthIntake) => void;
}

const CONDITIONS = [
  'General illness',
  'Injury',
  'Skin condition',
  'Respiratory',
  'Digestive',
  'Mental health',
  'Child health',
  'Maternal health',
  'Chronic condition',
  'Other',
];

const BODY_AREAS = ['Head', 'Chest', 'Abdomen', 'Back', 'Arms', 'Legs', 'Skin', 'Eyes', 'Ear nose throat', 'Other'];
const DURATIONS = ['Today', '2-7 days', '1-4 weeks', '1-6 months', 'Long term'];
const SEVERITIES = ['Mild', 'Moderate', 'Severe', 'Emergency'];
const RED_FLAGS = ['Fever', 'Bleeding', 'Severe pain', 'Breathing difficulty', 'Dizziness', 'None reported'];

const fieldClass = 'mt-1 w-full rounded-lg border px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white';

export default function HealthIntakeFields({ value, onChange }: Props) {
  const set = (key: keyof HealthIntake, fieldValue: string | string[]) => onChange({ ...value, [key]: fieldValue });

  const toggleFlag = (flag: string) => {
    if (flag === 'None reported') {
      set('red_flags', value.red_flags.includes(flag) ? [] : [flag]);
      return;
    }
    const withoutNone = value.red_flags.filter((item) => item !== 'None reported');
    set('red_flags', withoutNone.includes(flag) ? withoutNone.filter((item) => item !== flag) : [...withoutNone, flag]);
  };

  return (
    <div className="rounded-lg border border-indigo-100 bg-indigo-50/50 p-4 dark:border-indigo-900 dark:bg-indigo-900/20">
      <h3 className="text-sm font-semibold text-gray-900 dark:text-white">About the health need</h3>
      <p className="mt-0.5 text-xs text-gray-500">Select what applies. Optional fields can stay blank.</p>
      <div className="mt-3 grid gap-3 sm:grid-cols-2">
        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
          Condition category
          <select value={value.condition_category} onChange={(e) => set('condition_category', e.target.value)} className={fieldClass}>
            <option value="">Select…</option>
            {CONDITIONS.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
        </label>
        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
          Body area
          <select value={value.body_area} onChange={(e) => set('body_area', e.target.value)} className={fieldClass}>
            <option value="">Select…</option>
            {BODY_AREAS.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
        </label>
        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
          How long has it lasted?
          <select value={value.duration} onChange={(e) => set('duration', e.target.value)} className={fieldClass}>
            <option value="">Select…</option>
            {DURATIONS.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
        </label>
        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
          Severity
          <select value={value.severity} onChange={(e) => set('severity', e.target.value)} className={fieldClass}>
            <option value="">Select…</option>
            {SEVERITIES.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
        </label>
      </div>
      <fieldset className="mt-3">
        <legend className="text-sm font-medium text-gray-700 dark:text-gray-300">Symptoms or warning signs</legend>
        <div className="mt-2 flex flex-wrap gap-2">
          {RED_FLAGS.map((flag) => (
            <label key={flag} className="flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs text-gray-700 dark:border-gray-600 dark:text-gray-200">
              <input
                type="checkbox"
                checked={value.red_flags.includes(flag)}
                onChange={() => toggleFlag(flag)}
                className="h-3.5 w-3.5"
              />
              {flag}
            </label>
          ))}
        </div>
      </fieldset>
      <label className="mt-3 block text-sm font-medium text-gray-700 dark:text-gray-300">
        Additional health details
        <textarea
          value={value.notes}
          onChange={(e) => set('notes', e.target.value)}
          rows={3}
          maxLength={2000}
          placeholder="Medicines already taken, allergies, mobility needs…"
          className={fieldClass}
        />
      </label>
    </div>
  );
}
