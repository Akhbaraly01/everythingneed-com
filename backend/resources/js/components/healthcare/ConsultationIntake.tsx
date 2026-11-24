import {
    CONDITIONS,
    EMPTY_INTAKE,
    questionsFor,
    type IntakeValue,
} from '@/lib/healthcareIntake';

interface Props {
    value: IntakeValue;
    onChange: (value: IntakeValue) => void;
    title?: string;
}

const fieldClass = 'mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white';

export default function ConsultationIntake({ value, onChange, title = 'Reason for visit' }: Props) {
    const questions = questionsFor(value.condition);

    return (
        <div className="space-y-4 rounded-lg border border-indigo-100 bg-indigo-50/50 p-4 dark:border-indigo-900 dark:bg-indigo-900/20">
            <div>
                <h3 className="text-sm font-semibold text-gray-900 dark:text-white">{title}</h3>
                <p className="mt-0.5 text-xs text-gray-500">
                    Select the reason for the visit and answer the questions that apply. Required fields are marked *.
                </p>
            </div>

            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Main reason or condition *
                <select
                    value={value.condition}
                    onChange={(e) => onChange({ ...value, condition: e.target.value, answers: {} })}
                    className={fieldClass}
                    required
                >
                    <option value="">Select a condition or reason…</option>
                    {CONDITIONS.map((condition) => (
                        <option key={condition} value={condition}>{condition}</option>
                    ))}
                </select>
            </label>

            <div className="grid gap-3 sm:grid-cols-2">
                {questions.map((question) => {
                    const revealed = question.revealOn !== undefined && value.answers[question.key] === question.revealOn;
                    return (
                        <div key={question.key} className="text-sm font-medium text-gray-700 dark:text-gray-300">
                            <label className="block">
                                {question.label}{question.required ? ' *' : ''}
                                <select
                                    value={value.answers[question.key] ?? ''}
                                    onChange={(e) => {
                                        const next = {
                                            ...value,
                                            answers: { ...value.answers, [question.key]: e.target.value },
                                        };
                                        if (revealed || e.target.value !== question.revealOn) {
                                            delete next.answers[`${question.key}_detail`];
                                        }
                                        onChange(next);
                                    }}
                                    className={fieldClass}
                                    required={question.required}
                                >
                                    <option value="">Select…</option>
                                    {question.options.map((option) => (
                                        <option key={option} value={option}>{option}</option>
                                    ))}
                                </select>
                            </label>
                            {revealed && (
                                <label className="mt-2 block text-xs font-medium text-gray-600 dark:text-gray-300">
                                    {question.revealLabel ?? 'Please describe'}
                                    <textarea
                                        value={value.answers[`${question.key}_detail`] ?? ''}
                                        onChange={(e) => onChange({
                                            ...value,
                                            answers: { ...value.answers, [`${question.key}_detail`]: e.target.value },
                                        })}
                                        rows={2}
                                        maxLength={500}
                                        placeholder={question.revealPlaceholder ?? 'Type details…'}
                                        className={fieldClass}
                                    />
                                </label>
                            )}
                        </div>
                    );
                })}
            </div>

            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Anything else the professional should know?
                <textarea
                    value={value.notes}
                    onChange={(e) => onChange({ ...value, notes: e.target.value })}
                    rows={3}
                    maxLength={2000}
                    placeholder="Describe symptoms, medicines, allergies, or anything you want the professional to see."
                    className={fieldClass}
                />
            </label>
        </div>
    );
}

export { EMPTY_INTAKE };
export type { IntakeValue } from '@/lib/healthcareIntake';
