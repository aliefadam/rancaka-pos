export const shouldWarnAboutPurchaseDraft = (
    { isDirty, processing, saved },
    visit = null,
    submissionVisit = null,
) =>
    !saved &&
    (isDirty || processing) &&
    !(visit && visit === submissionVisit);
