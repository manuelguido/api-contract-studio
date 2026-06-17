export interface SchemaNode {
    key: string;
    path: string;
    type: string;
    types: string[];
    optional: boolean;
    nullable: boolean;
    inconsistent: boolean;
    presentCount: number;
    scopeCount: number;
    sample: string;
    children: SchemaNode[];
    item: SchemaNode | null;
}

export interface AnalysisSummary {
    fields: number;
    objects: number;
    arrays: number;
    optional: number;
    nullable: number;
    inconsistent: number;
}

export interface ContractArtifacts {
    typescript: string;
    laravel: string;
    openapi: string;
}

export interface ContractAnalysis {
    schema: SchemaNode;
    summary: AnalysisSummary;
    artifacts: ContractArtifacts;
    warnings: string[];
}
