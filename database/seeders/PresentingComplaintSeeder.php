<?php

namespace Database\Seeders;

/**
 * Fills the "Presenting Complaints" box with the symptoms an OPD actually sees,
 * each coded to ICD-10-CM.
 *
 * The term is the wording a clinician picks in the clinic; the mapping display
 * is the official ICD-10-CM name, which is often not what anyone says out loud
 * ("Fits" is coded R56.9 "Unspecified convulsions"). Keeping both means the
 * clinic reads in its own language while the FHIR export carries the standard
 * one.
 *
 * Every code here was checked against the NLM Clinical Table Search Service
 * before being written down. Symptom codes only — a complaint is what the
 * patient reports, not a diagnosis, so "Fever" is R50.9 and never A90 Dengue.
 */
class PresentingComplaintSeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: string, 2: string}> term, code, official display */
    private const COMPLAINTS = [

        // Constitutional
        ['Fever',                            'R50.9',  'Fever, unspecified'],
        ['Chills',                           'R68.83', 'Chills (without fever)'],
        ['Night sweats',                     'R61',    'Generalized hyperhidrosis'],
        ['Fatigue',                          'R53.83', 'Other fatigue'],
        ['Generalized weakness',             'R53.1',  'Weakness'],
        ['Loss of appetite',                 'R63.0',  'Anorexia'],
        ['Weight loss',                      'R63.4',  'Abnormal weight loss'],
        ['Excessive thirst',                 'R63.1',  'Polydipsia'],

        // Respiratory and ENT
        ['Cough',                            'R05.9',  'Cough, unspecified'],
        ['Coughing up blood',                'R04.2',  'Hemoptysis'],
        ['Nose bleed',                       'R04.0',  'Epistaxis'],
        ['Nasal congestion',                 'R09.81', 'Nasal congestion'],
        ['Runny nose',                       'J34.89', 'Other specified disorders of nose and nasal sinuses'],
        ['Postnasal drip',                   'R09.82', 'Postnasal drip'],
        ['Sore throat',                      'R07.0',  'Pain in throat'],
        ['Hoarseness',                       'R49.0',  'Dysphonia'],
        ['Shortness of breath',              'R06.02', 'Shortness of breath'],
        ['Wheezing',                         'R06.2',  'Wheezing'],
        ['Ear pain',                         'H92.09', 'Otalgia, unspecified ear'],

        // Cardiovascular
        ['Chest pain',                       'R07.9',  'Chest pain, unspecified'],
        ['Palpitations',                     'R00.2',  'Palpitations'],
        ['Ankle swelling',                   'R60.0',  'Localized edema'],
        ['Generalized body swelling',        'R60.1',  'Generalized edema'],
        ['Fainting',                         'R55',    'Syncope and collapse'],

        // Neurological
        ['Headache',                         'R51.9',  'Headache, unspecified'],
        ['Dizziness',                        'R42',    'Dizziness and giddiness'],
        ['Numbness',                         'R20.0',  'Anesthesia of skin'],
        ['Tremor',                           'R25.1',  'Tremor, unspecified'],
        ['Fits',                             'R56.9',  'Unspecified convulsions'],
        ['Difficulty sleeping',              'G47.00', 'Insomnia, unspecified'],
        ['Blurred vision',                   'H53.8',  'Other visual disturbances'],

        // Gastrointestinal
        ['Abdominal pain',                   'R10.9',  'Unspecified abdominal pain'],
        ['Epigastric pain',                  'R10.13', 'Epigastric pain'],
        ['Heartburn',                        'R12',    'Heartburn'],
        ['Nausea',                           'R11.0',  'Nausea'],
        ['Vomiting',                         'R11.10', 'Vomiting, unspecified'],
        ['Nausea with vomiting',             'R11.2',  'Nausea with vomiting, unspecified'],
        ['Abdominal distension',             'R14.0',  'Abdominal distension (gaseous)'],
        ['Diarrhoea',                        'R19.7',  'Diarrhea, unspecified'],
        ['Constipation',                     'K59.00', 'Constipation, unspecified'],
        ['Blood in stools',                  'K92.1',  'Melena'],
        ['Bleeding per rectum',              'K62.5',  'Hemorrhage of anus and rectum'],
        ['Difficulty swallowing',            'R13.10', 'Dysphagia, unspecified'],
        ['Jaundice',                         'R17',    'Unspecified jaundice'],

        // Genitourinary
        ['Painful urination',                'R30.0',  'Dysuria'],
        ['Increased frequency of urination', 'R35.0',  'Frequency of micturition'],
        ['Blood in urine',                   'R31.9',  'Hematuria, unspecified'],

        // Musculoskeletal
        ['Low back pain',                    'M54.50', 'Low back pain, unspecified'],
        ['Neck pain',                        'M54.2',  'Cervicalgia'],
        ['Joint pain',                       'M25.50', 'Pain in unspecified joint'],
        ['Body aches',                       'M79.10', 'Myalgia, unspecified site'],

        // Skin
        ['Skin rash',                        'R21',    'Rash and other nonspecific skin eruption'],
        ['Itching',                          'L29.9',  'Pruritus, unspecified'],
        ['Pallor',                           'R23.1',  'Pallor'],
    ];

    public function run(): void
    {
        $this->seedBox('presenting_complaints', 'icd10cm', self::COMPLAINTS);
    }
}
