<?php

namespace Database\Seeders;

/**
 * Menstrual History, coded to ICD-10-CM.
 *
 * Disorders of menstruation are N91–N95; the states that are not disorders
 * (pregnancy, contraception, an IUCD in place) are Z-codes, which is where
 * ICD-10-CM puts a circumstance that is not a disease. Both are ICD-10-CM, so
 * the box needs only one binding.
 *
 * Physiological normality has no code — ICD-10-CM has nothing to say about
 * "Regular cycles" — so those terms are seeded uncoded rather than forced into
 * the nearest disorder.
 */
class MenstrualHistorySeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> term, code, official display */
    private const TERMS = [

        // Normal — no code exists for these, and inventing one would be a lie
        ['Regular cycles',            null,     null],
        ['LMP normal',                null,     null],
        ['Not sexually active',       null,     null],

        // Disorders of menstruation
        ['Irregular cycles',          'N92.6',  'Irregular menstruation, unspecified'],
        ['Oligomenorrhoea',           'N91.5',  'Oligomenorrhea, unspecified'],
        ['Primary Amenorrhoea',       'N91.0',  'Primary amenorrhea'],
        ['Secondary Amenorrhoea',     'N91.1',  'Secondary amenorrhea'],
        ['Amenorrhoea',               'N91.2',  'Amenorrhea, unspecified'],
        ['Dysmenorrhoea',             'N94.6',  'Dysmenorrhea, unspecified'],
        ['Menorrhagia',               'N92.0',  'Excessive and frequent menstruation with regular cycle'],
        ['Metrorrhagia',              'N92.1',  'Excessive and frequent menstruation with irregular cycle'],
        ['Premenstrual Syndrome',     'N94.3',  'Premenstrual tension syndrome'],

        // Menopause
        ['Postmenopausal',            'Z78.0',  'Asymptomatic menopausal state'],
        ['Menopausal Symptoms',       'N95.1',  'Menopausal and female climacteric states'],
        ['Postmenopausal Bleeding',   'N95.0',  'Postmenopausal bleeding'],

        // Circumstances, not diseases
        ['Currently Pregnant',        'Z33.1',  'Pregnant state, incidental'],
        ['On Oral Contraceptives',    'Z79.3',  'Long term (current) use of hormonal contraceptives'],
        ['IUCD in situ',              'Z97.5',  'Presence of (intrauterine) contraceptive device'],
        ['Sterilisation Done',        'Z98.51', 'Tubal ligation status'],
    ];

    public function run(): void
    {
        $this->seedBox('menstrual_history', 'icd10cm', self::TERMS);
    }
}
