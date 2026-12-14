import Foundation
import PDFKit

let bytes = FileHandle.standardInput.readDataToEndOfFile()
guard let document = PDFDocument(data: bytes), document.pageCount > 0 else {
    FileHandle.standardError.write(Data("PDFKit could not read the report.\n".utf8))
    exit(1)
}

let pages = (0..<document.pageCount).map { document.page(at: $0)?.string ?? "" }
print(pages.joined(separator: "\u{000C}"))
