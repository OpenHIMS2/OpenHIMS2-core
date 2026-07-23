<?php

namespace Database\Seeders;

/**
 * The six examination findings boxes, coded to ICD-10-CM where ICD-10-CM has
 * anything to say.
 *
 * It often does not, and this seeder does not pretend otherwise. ICD-10-CM is a
 * classification of disease: it codes abnormality and is silent on normality, so
 * "Hepatomegaly" is R16.0 while "Soft, non-tender abdomen" is seeded uncoded —
 * there is no code for a normal abdomen, and the nearest one would be a
 * falsehood.
 *
 * A second class stays uncoded on purpose: findings whose only ICD-10-CM home is
 * a wastebasket code. Crepitations, reduced air entry and a dull percussion note
 * all land in R09.89 "Other specified symptoms and signs involving the
 * circulatory and respiratory systems", which distinguishes none of them from
 * each other. Exporting three different findings under one code that means
 * "something respiratory" is worse than exporting the words the clinician wrote:
 * it looks like meaning and carries none.
 *
 * SNOMED CT codes physical findings properly, including normal ones. When it is
 * licensed here, these boxes can be rebound and the terms recoded; the terms
 * themselves would not change.
 */
class ExaminationFindingSeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const GENERAL = [
        ['Alert and oriented',            null,     null],
        ['Well looking',                  null,     null],
        ['Ill looking',                   null,     null],
        ['Normal hydration',              null,     null],
        ['No pallor',                     null,     null],
        ['Pallor',                        'R23.1',  'Pallor'],
        ['Jaundice',                      'R17',    'Unspecified jaundice'],
        ['Central cyanosis',              'R23.0',  'Cyanosis'],
        ['Clubbing of fingers',           'R68.3',  'Clubbing of fingers'],
        ['Ankle oedema',                  'R60.0',  'Localized edema'],
        ['Generalised oedema',            'R60.1',  'Generalized edema'],
        ['Localised lymphadenopathy',     'R59.0',  'Localized enlarged lymph nodes'],
        ['Generalised lymphadenopathy',   'R59.1',  'Generalized enlarged lymph nodes'],
        ['Dehydration',                   'E86.0',  'Dehydration'],
        ['Cachexia',                      'R64',    'Cachexia'],
        ['Obesity',                       'E66.9',  'Obesity, unspecified'],
        ['Febrile',                       'R50.9',  'Fever, unspecified'],
    ];

    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const CARDIOLOGY = [
        ['Normal S1 S2, no murmurs',      null,     null],
        ['Apex beat not displaced',       null,     null],
        ['Displaced apex beat',           null,     null],
        ['Raised JVP',                    null,     null],
        ['Peripheral pulses palpable',    null,     null],
        ['Cardiac murmur',                'R01.1',  'Cardiac murmur, unspecified'],
        ['Innocent murmur',               'R01.0',  'Benign and innocent cardiac murmurs'],
        ['Tachycardia',                   'R00.0',  'Tachycardia, unspecified'],
        ['Bradycardia',                   'R00.1',  'Bradycardia, unspecified'],
        ['Irregularly irregular pulse',   'R00.8',  'Other abnormalities of heart beat'],
        ['Ankle oedema',                  'R60.0',  'Localized edema'],
    ];

    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const RESPIRATORY = [
        ['Normal vesicular breathing',    null,     null],
        ['Chest clear',                   null,     null],
        // R09.89 would take all four of these and tell them apart from nothing.
        ['Bilateral basal crepitations',  null,     null],
        ['Reduced air entry',             null,     null],
        ['Bronchial breathing',           null,     null],
        ['Dull percussion note',          null,     null],
        // ICD-10-CM has no code for bradypnoea — R06.81, the code next to
        // tachypnoea, is apnoea, which is a different finding.
        ['Bradypnoea',                    null,     null],
        ['Wheeze',                        'R06.2',  'Wheezing'],
        ['Stridor',                       'R06.1',  'Stridor'],
        ['Tachypnoea',                    'R06.82', 'Tachypnea, not elsewhere classified'],
        ['Apnoea',                        'R06.81', 'Apnea, not elsewhere classified'],
        ['Hypoxaemia',                    'R09.02', 'Hypoxemia'],
    ];

    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const ABDOMINAL = [
        ['Soft, non-tender abdomen',      null,     null],
        ['Bowel sounds present',          null,     null],
        ['No organomegaly',               null,     null],
        ['Abdominal tenderness',          'R10.819', 'Abdominal tenderness, unspecified site'],
        ['Rebound tenderness',            'R10.829', 'Rebound abdominal tenderness, unspecified site'],
        ['Abdominal guarding',            'R19.30',  'Abdominal rigidity, unspecified site'],
        ['Abdominal distension',          'R14.0',   'Abdominal distension (gaseous)'],
        ['Hepatomegaly',                  'R16.0',   'Hepatomegaly, not elsewhere classified'],
        ['Splenomegaly',                  'R16.1',   'Splenomegaly, not elsewhere classified'],
        ['Hepatosplenomegaly',            'R16.2',   'Hepatomegaly with splenomegaly, not elsewhere classified'],
        ['Ascites',                       'R18.8',   'Other ascites'],
        ['Abdominal mass',                'R19.00',  'Intra-abdominal and pelvic swelling, mass and lump, unspecified site'],
        ['Absent bowel sounds',           'R19.11',  'Absent bowel sounds'],
        ['Hyperactive bowel sounds',      'R19.12',  'Hyperactive bowel sounds'],
    ];

    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const NEUROLOGICAL = [
        ['GCS 15/15',                     null,     null],
        ['Normal power all four limbs',   null,     null],
        ['Normal tone',                   null,     null],
        ['No focal neurological deficits', null,    null],
        ['Confusion',                     'R41.0',  'Disorientation, unspecified'],
        ['Hemiparesis',                   'G81.90', 'Hemiplegia, unspecified affecting unspecified side'],
        ['Generalised muscle weakness',   'M62.81', 'Muscle weakness (generalized)'],
        ['Abnormal reflexes',             'R29.2',  'Abnormal reflex'],
        ['Ataxic gait',                   'R26.0',  'Ataxic gait'],
        ['Unsteadiness on feet',          'R26.81', 'Unsteadiness on feet'],
        ['Tremor',                        'R25.1',  'Tremor, unspecified'],
        ['Neck stiffness',                'R29.1',  'Meningismus'],
        ['Dysarthria',                    'R47.1',  'Dysarthria and anarthria'],
        ['Aphasia',                       'R47.01', 'Aphasia'],
        ['Sensory loss',                  'R20.0',  'Anesthesia of skin'],
    ];

    /** @var array<int, array{0: string, 1: ?string, 2: ?string}> */
    private const DERMATOLOGICAL = [
        ['Normal skin',                   null,     null],
        ['No rash',                       null,     null],
        ['Skin ulcer',                    null,     null],
        ['Maculopapular rash',            'R21',    'Rash and other nonspecific skin eruption'],
        ['Erythema',                      'R21',    'Rash and other nonspecific skin eruption'],
        ['Petechiae',                     'R23.3',  'Spontaneous ecchymoses'],
        ['Bruising',                      'R23.3',  'Spontaneous ecchymoses'],
        ['Vesicular lesions',             'R23.8',  'Other skin changes'],
        ['Dry skin',                      'L85.3',  'Xerosis cutis'],
        ['Itching',                       'L29.9',  'Pruritus, unspecified'],
        ['Pitting oedema',                'R60.0',  'Localized edema'],
        ['Pallor of palmar creases',      'R23.1',  'Pallor'],
        ['Jaundice',                      'R17',    'Unspecified jaundice'],
        ['Cyanosis',                      'R23.0',  'Cyanosis'],
    ];

    public function run(): void
    {
        $this->seedBox('general_looking', 'icd10cm', self::GENERAL);
        $this->seedBox('cardiology_findings', 'icd10cm', self::CARDIOLOGY);
        $this->seedBox('respiratory_findings', 'icd10cm', self::RESPIRATORY);
        $this->seedBox('abdominal_findings', 'icd10cm', self::ABDOMINAL);
        $this->seedBox('neurological_findings', 'icd10cm', self::NEUROLOGICAL);
        $this->seedBox('dermatological_findings', 'icd10cm', self::DERMATOLOGICAL);
    }
}
