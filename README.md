# silverstripe-rag

## WARNING - Experimental

!IMPORTANT! we want to make sure that unvetted content is not leaked during ingestion. Check modules and custom project code for vulnerabilities. This opens the system up to abuse.

One such example is user uploaded files (userdefinedforms module). THIS HAS NOT YET BEEN ADDRESSED:

You want to exclude files in these folders: SilverStripe\UserForms\Model\EditableFormField\EditableFileField::FolderID

Interim mitigation: set doNotIngest on ditableFileField asset folders

## todo

- currently ingestion metadata (Ingested, IngestionStatus) is updated during jit content editing as well as batch ingestion, leaving all pages as 'modified', because metadata is only written, not published. Find a better way
