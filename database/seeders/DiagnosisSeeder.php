<?php

namespace Database\Seeders;

/**
 * Working Diagnosis and Differential Diagnosis, coded to ICD-10-CM.
 *
 * Both boxes are filled from one list. A differential is not a different kind of
 * concept from a working diagnosis — it is the same disease, held with less
 * certainty — so the vocabulary is the same and only the clinician's confidence
 * differs. Keeping one list also means a diagnosis cannot end up coded in one
 * box and uncoded in the other.
 *
 * Diseases here, not symptoms: a complaint of "Fever" belongs in Presenting
 * Complaints (R50.9), while "Dengue Fever" (A90) is a diagnosis. Codes are the
 * unspecified/uncomplicated variants, which is what an OPD can honestly assert
 * without the workup that a more specific code would claim to have been done.
 */
class DiagnosisSeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: string, 2: string}> term, code, official display */
    private const DIAGNOSES = [

        // Infections — respiratory
        ['Acute Upper Respiratory Infection', 'J06.9',   'Acute upper respiratory infection, unspecified'],
        ['Acute Pharyngitis',                 'J02.9',   'Acute pharyngitis, unspecified'],
        ['Acute Tonsillitis',                 'J03.90',  'Acute tonsillitis, unspecified'],
        ['Acute Bronchitis',                  'J20.9',   'Acute bronchitis, unspecified'],
        ['Pneumonia',                         'J18.9',   'Pneumonia, unspecified organism'],
        ['Influenza',                         'J11.1',   'Influenza due to unidentified influenza virus with other respiratory manifestations'],
        ['Acute Sinusitis',                   'J01.90',  'Acute sinusitis, unspecified'],

        // Infections — systemic and tropical
        ['Viral Fever',                       'B34.9',   'Viral infection, unspecified'],
        ['Dengue Fever',                      'A90',     'Dengue fever [classical dengue]'],
        ['Dengue Haemorrhagic Fever',         'A91',     'Dengue hemorrhagic fever'],
        ['Leptospirosis',                     'A27.9',   'Leptospirosis, unspecified'],
        ['Typhoid Fever',                     'A01.00',  'Typhoid fever, unspecified'],
        ['Chikungunya',                       'A92.0',   'Chikungunya virus disease'],
        ['Acute Gastroenteritis',             'A09',     'Infectious gastroenteritis and colitis, unspecified'],

        // Infections — other
        ['Urinary Tract Infection',           'N39.0',   'Urinary tract infection, site not specified'],
        ['Acute Pyelonephritis',              'N10',     'Acute pyelonephritis'],
        ['Cellulitis',                        'L03.90',  'Cellulitis, unspecified'],
        ['Acute Otitis Media',                'H66.90',  'Otitis media, unspecified, unspecified ear'],
        ['Conjunctivitis',                    'H10.9',   'Unspecified conjunctivitis'],
        ['Dermatophytosis',                   'B35.9',   'Dermatophytosis, unspecified'],
        ['Scabies',                           'B86',     'Scabies'],

        // Cardiovascular
        ['Hypertension',                      'I10',     'Essential (primary) hypertension'],
        ['Angina Pectoris',                   'I20.9',   'Angina pectoris, unspecified'],
        ['Acute Myocardial Infarction',       'I21.9',   'Acute myocardial infarction, unspecified'],
        ['Heart Failure',                     'I50.9',   'Heart failure, unspecified'],
        ['Atrial Fibrillation',               'I48.91',  'Unspecified atrial fibrillation'],
        ['Cerebrovascular Accident',          'I63.9',   'Cerebral infarction, unspecified'],

        // Endocrine and metabolic
        ['Type 2 Diabetes Mellitus',          'E11.9',   'Type 2 diabetes mellitus without complications'],
        ['Type 2 Diabetes with Hyperglycaemia', 'E11.65', 'Type 2 diabetes mellitus with hyperglycemia'],
        ['Dyslipidaemia',                     'E78.5',   'Hyperlipidemia, unspecified'],
        ['Hypothyroidism',                    'E03.9',   'Hypothyroidism, unspecified'],
        ['Hyperthyroidism',                   'E05.90',  'Thyrotoxicosis, unspecified without thyrotoxic crisis or storm'],
        ['Dehydration',                       'E86.0',   'Dehydration'],

        // Respiratory (chronic)
        ['Bronchial Asthma',                  'J45.909', 'Unspecified asthma, uncomplicated'],
        ['Asthma Exacerbation',               'J45.901', 'Unspecified asthma with (acute) exacerbation'],
        ['COPD Exacerbation',                 'J44.1',   'Chronic obstructive pulmonary disease with (acute) exacerbation'],

        // Gastrointestinal
        ['Acute Gastritis',                   'K29.00',  'Acute gastritis without bleeding'],
        ['Peptic Ulcer Disease',              'K27.9',   'Peptic ulcer, site unspecified, unspecified as acute or chronic, without hemorrhage or perforation'],
        ['GORD',                              'K21.9',   'Gastro-esophageal reflux disease without esophagitis'],
        ['Acute Appendicitis',                'K35.80',  'Unspecified acute appendicitis'],
        ['Haemorrhoids',                      'K64.9',   'Unspecified hemorrhoids'],
        ['Renal Colic',                       'N23',     'Unspecified renal colic'],

        // Musculoskeletal
        ['Osteoarthritis of Knee',            'M17.9',   'Osteoarthritis of knee, unspecified'],
        ['Lumbar Spondylosis',                'M47.816', 'Spondylosis without myelopathy or radiculopathy, lumbar region'],
        ['Gout',                              'M10.9',   'Gout, unspecified'],
        ['Rheumatoid Arthritis',              'M06.9',   'Rheumatoid arthritis, unspecified'],

        // Neurological
        ['Migraine',                          'G43.909', 'Migraine, unspecified, not intractable, without status migrainosus'],
        ['Tension-Type Headache',             'G44.209', 'Tension-type headache, unspecified, not intractable'],
        ['Benign Paroxysmal Vertigo',         'H81.10',  'Benign paroxysmal vertigo, unspecified ear'],

        // Haematological, allergic and psychiatric
        ['Anaemia',                           'D64.9',   'Anemia, unspecified'],
        ['Iron Deficiency Anaemia',           'D50.9',   'Iron deficiency anemia, unspecified'],
        ['Allergic Rhinitis',                 'J30.9',   'Allergic rhinitis, unspecified'],
        ['Urticaria',                         'L50.9',   'Urticaria, unspecified'],
        ['Depression',                        'F32.9',   'Major depressive disorder, single episode, unspecified'],
        ['Anxiety Disorder',                  'F41.9',   'Anxiety disorder, unspecified'],
    ];

    public function run(): void
    {
        $this->seedBox('working_diagnosis', 'icd10cm', self::DIAGNOSES);
        $this->seedBox('differential_diagnosis', 'icd10cm', self::DIAGNOSES);
    }
}
